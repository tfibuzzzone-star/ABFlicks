import Core
import SwiftUI
import UserNotifications

@main
struct ABFlicksApp: App {
    @UIApplicationDelegateAdaptor(Delegate.self) private var delegate
    @Environment(\.scenePhase) private var phase
    @State private var model = AppModel.shared

    var body: some Scene {
        WindowGroup {
            Tabs()
                .environment(model)
                .preferredColorScheme(.dark)
                .tint(.white)
                .onOpenURL { url in
                    if let film = Place.film(from: url) { model.open(film) }
                }
                .task { await model.refresh() }
                .onChange(of: phase) { _, now in
                    if now == .active { Task { await model.refresh() } }
                }
        }
    }
}

struct Tabs: View {
    @Environment(AppModel.self) private var model

    var body: some View {
        @Bindable var model = model
        TabView(selection: $model.tab) {
            HomeView().tabItem { Label("Home", systemImage: "house.fill") }.tag(AppModel.Tab.home)
            DatesView().tabItem { Label("Dates", systemImage: "calendar") }.tag(AppModel.Tab.dates)
            MyListView().tabItem { Label("My List", systemImage: "bookmark.fill") }.tag(AppModel.Tab.list)
            SearchView().tabItem { Label("Search", systemImage: "magnifyingglass") }.tag(AppModel.Tab.search)
        }
        .sensoryFeedback(.selection, trigger: model.tab)
        .sheet(item: $model.opened) { film in
            NavigationStack { FilmView(card: film).films() }
                .remindersOff(when: true)
                .preferredColorScheme(.dark)
        }
        .remindersOff(when: model.opened == nil)
    }
}

/// The message has to sit on whatever is in front: the tabs, or a film opened from the widget or a reminder.
private struct RemindersOff: ViewModifier {
    @Environment(AppModel.self) private var model
    let front: Bool

    func body(content: Content) -> some View {
        content
            .alert("Reminders are off", isPresented: Binding(get: { front && model.remindersBlocked }, set: { if front { model.remindersBlocked = $0 } })) {
                Button("Open Settings") {
                    if let url = URL(string: UIApplication.openNotificationSettingsURLString) { UIApplication.shared.open(url) }
                }
                Button("Not now", role: .cancel) {}
            } message: {
                Text("To hear about release days, allow notifications for ABFlicks in Settings.")
            }
    }
}

private extension View {
    func remindersOff(when front: Bool) -> some View { modifier(RemindersOff(front: front)) }
}

/// Opens the right film when a reminder is tapped.
final class Delegate: NSObject, UIApplicationDelegate, UNUserNotificationCenterDelegate {
    func application(_ application: UIApplication, didFinishLaunchingWithOptions options: [UIApplication.LaunchOptionsKey: Any]? = nil) -> Bool {
        UNUserNotificationCenter.current().delegate = self
        return true
    }

    func userNotificationCenter(_ center: UNUserNotificationCenter, didReceive response: UNNotificationResponse) async {
        guard let link = response.notification.request.content.userInfo["link"] as? String else { return }
        await MainActor.run { AppModel.shared.open(link) }
    }

    func userNotificationCenter(_ center: UNUserNotificationCenter, willPresent notification: UNNotification) async -> UNNotificationPresentationOptions {
        [.banner, .sound]
    }
}
