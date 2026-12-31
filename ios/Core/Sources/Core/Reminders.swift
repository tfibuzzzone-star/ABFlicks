import Foundation

public struct Reminder: Equatable, Sendable {
    public var id: String
    public var title: String
    public var body: String
    public var link: String
    public var at: Date
}

public enum Reminders {
    /// An iPhone keeps 64 waiting reminders per app at most.
    public static let most = 60

    /// Two reminders a film: 10 in the morning the day before, and 9 in the morning on the day, India time.
    public static func plan(_ list: SavedList, now: Date = Date()) -> [Reminder] {
        var out = [Reminder]()
        for f in list.coming(now: now) where f.remind {
            guard let day = Days.date(f.card.date), let eve = Days.calendar.date(byAdding: .day, value: -1, to: day) else { continue }
            let when = Days.long(f.card.date)
            for (key, base, hour, words) in [("eve", eve, 10, "releases tomorrow"), ("day", day, 9, "is out today")] {
                guard let at = Days.calendar.date(byAdding: .hour, value: hour, to: base), at > now else { continue }
                out.append(Reminder(id: "\(key):\(f.id)", title: "\(f.card.title) \(words)", body: "\(when). Tap to see details.", link: f.id, at: at))
            }
        }
        return Array(out.sorted { ($0.at, $0.id) < ($1.at, $1.id) }.prefix(most))
    }
}
