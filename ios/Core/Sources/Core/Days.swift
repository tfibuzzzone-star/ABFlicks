import Foundation

/// Release dates are days in India, wherever the phone is.
public enum Days {
    public static let india = TimeZone(identifier: "Asia/Kolkata") ?? TimeZone(secondsFromGMT: 19800)!

    public static var calendar: Calendar {
        var c = Calendar(identifier: .gregorian)
        c.timeZone = india
        return c
    }

    /// Midnight in India on a "2027-01-01" day. Nil when the text is not a real date.
    public static func date(_ day: String) -> Date? {
        let p = day.split(separator: "-", omittingEmptySubsequences: false)
        guard p.count == 3, p[0].count == 4, p[1].count == 2, p[2].count == 2,
              let y = Int(p[0]), let m = Int(p[1]), let d = Int(p[2]) else { return nil }
        let parts = DateComponents(year: y, month: m, day: d)
        guard let date = calendar.date(from: parts) else { return nil }
        let back = calendar.dateComponents([.year, .month, .day], from: date)
        return back.year == y && back.month == m && back.day == d ? date : nil
    }

    /// Whole days from now until the release. 0 is today, below 0 is past.
    public static func until(_ day: String, now: Date = Date()) -> Int? {
        guard let end = date(day) else { return nil }
        return calendar.dateComponents([.day], from: calendar.startOfDay(for: now), to: end).day
    }

    /// "Today", "Tomorrow" or "9 days". Nil when the film is out or has no date.
    public static func countdown(_ day: String, now: Date = Date()) -> String? {
        guard let n = until(day, now: now), n >= 0 else { return nil }
        return n == 0 ? "Today" : n == 1 ? "Tomorrow" : "\(n) days"
    }

    /// "1 January 2027"
    public static func long(_ day: String) -> String {
        guard let d = date(day) else { return "" }
        let f = DateFormatter()
        f.locale = Locale(identifier: "en_IN")
        f.calendar = calendar
        f.timeZone = india
        f.dateFormat = "d MMMM yyyy"
        return f.string(from: d)
    }
}
