import Core
import Observation
import SwiftUI
import UserNotifications
import WidgetKit

@MainActor
@Observable
final class AppModel {
    enum Tab: Hashable { case home, dates, list, search }

    static let shared = AppModel()

    var tab = Tab.home
    var opened: Card?
    var remindersBlocked = false
    private(set) var home: Home?
    private(set) var problem: String?
    private(set) var list: SavedList

    let feed = Feed()
    private var lastRefresh = Date.distantPast
    private var refreshing = false
    private var planning: Task<Void, Never>?

    private init() {
        list = SavedList.load(from: Place.list)
        // The last answer is shown at once, also without internet.
        if let data = try? Data(contentsOf: Place.home) { home = try? Feed.read(Home.self, from: data) }
    }

    func refresh(force: Bool = false) async {
        guard !refreshing, force || Date().timeIntervalSince(lastRefresh) > 300 else { return }
        refreshing = true
        defer { refreshing = false }
        do {
            let (fresh, data) = try await feed.home()
            home = fresh
            problem = nil
            lastRefresh = Date()
            try? FileManager.default.createDirectory(at: Place.folder, withIntermediateDirectories: true)
            try? data.write(to: Place.home, options: .atomic)
            if list.update(from: fresh.soon) { changed() }
        } catch FeedError.tooNew {
            problem = "Please update ABFlicks in the App Store to see the latest."
        } catch {
            if !(error is CancellationError), (error as? URLError)?.code != .cancelled {
                problem = "Can’t reach ABFlicks. Check your internet and try again."
            }
        }
    }

    // MARK: Films

    func open(_ link: String) {
        guard feed.filmURL(link) != nil else { return }
        let known = list.films.map(\.card) + (home.map { $0.soon + $0.streaming + $0.top + $0.essential } ?? [])
        opened = known.first { $0.link == link } ?? Card(title: "", link: link)
    }

    func toggle(_ card: Card) {
        list.toggle(card)
        changed()
    }

    func setReminder(_ card: Card, _ on: Bool) async {
        if on {
            let allowed = (try? await UNUserNotificationCenter.current().requestAuthorization(options: [.alert, .sound])) ?? false
            guard allowed else {
                remindersBlocked = true
                return
            }
        }
        list.setReminder(card, on)
        changed()
    }

    /// A film page can know a newer date than the list does.
    func learned(_ film: Film, from link: String) {
        var card = film.card
        card.link = link
        if list.update(from: [card]) { changed() }
    }

    private func changed() {
        try? list.save(to: Place.list)
        let now = list
        planning?.cancel()
        planning = Task {
            await Self.schedule(Reminders.plan(now))
            await Posters.keep(now.films.map(\.card.image))
            WidgetCenter.shared.reloadAllTimelines()
        }
        WidgetCenter.shared.reloadAllTimelines()
    }

    private static func schedule(_ plan: [Reminder]) async {
        let center = UNUserNotificationCenter.current()
        center.removeAllPendingNotificationRequests()
        for r in plan {
            if Task.isCancelled { return }
            let content = UNMutableNotificationContent()
            content.title = r.title
            content.body = r.body
            content.sound = .default
            content.userInfo = ["link": r.link]
            var when = Days.calendar.dateComponents([.year, .month, .day, .hour, .minute], from: r.at)
            when.calendar = Days.calendar
            when.timeZone = Days.india
            try? await center.add(UNNotificationRequest(identifier: r.id, content: content, trigger: UNCalendarNotificationTrigger(dateMatching: when, repeats: false)))
        }
    }
}
