import Foundation

public struct Saved: Codable, Hashable, Identifiable, Sendable {
    public var card: Card
    public var remind: Bool
    public var added: Date
    public var id: String { card.link }

    public init(card: Card, remind: Bool = false, added: Date = Date()) {
        self.card = card
        self.remind = remind
        self.added = added
    }
}

/// My List. It lives in one small file on the phone, shared with the widget.
public struct SavedList: Codable, Equatable, Sendable {
    public private(set) var films: [Saved]

    public init(films: [Saved] = []) { self.films = films }

    public func has(_ link: String) -> Bool { films.contains { $0.id == link } }
    public func reminds(_ link: String) -> Bool { films.first { $0.id == link }?.remind ?? false }

    public mutating func toggle(_ card: Card, now: Date = Date()) {
        if has(card.link) { films.removeAll { $0.id == card.link } } else { films.insert(Saved(card: card, added: now), at: 0) }
    }

    /// Turning a reminder on also saves the film. Turning it off keeps the film in the list.
    public mutating func setReminder(_ card: Card, _ on: Bool, now: Date = Date()) {
        if let i = films.firstIndex(where: { $0.id == card.link }) {
            films[i].remind = on
        } else if on {
            films.insert(Saved(card: card, remind: true, added: now), at: 0)
        }
    }

    /// Takes over new release dates and posters. Returns true when anything changed.
    @discardableResult
    public mutating func update(from cards: [Card]) -> Bool {
        let fresh = Dictionary(cards.map { ($0.link, $0) }, uniquingKeysWith: { a, _ in a })
        let before = films
        for i in films.indices {
            guard let c = fresh[films[i].id] else { continue }
            if !c.date.isEmpty { films[i].card.date = c.date }
            if !c.image.isEmpty { films[i].card.image = c.image }
            if !c.title.isEmpty { films[i].card.title = c.title }
        }
        return films != before
    }

    /// Films still to come, nearest first.
    public func coming(now: Date = Date()) -> [Saved] {
        films.filter { (Days.until($0.card.date, now: now) ?? -1) >= 0 }.sorted { ($0.card.date, $0.card.title) < ($1.card.date, $1.card.title) }
    }

    public func toWatch(now: Date = Date()) -> [Saved] {
        films.filter { (Days.until($0.card.date, now: now) ?? -1) < 0 }
    }

    public static func load(from file: URL) -> SavedList {
        guard let data = try? Data(contentsOf: file) else { return SavedList() }
        if let list = try? JSONDecoder().decode(SavedList.self, from: data) { return list }
        // Never write over a list that could not be read: keep it to one side.
        let aside = file.deletingPathExtension().appendingPathExtension("unreadable.json")
        try? FileManager.default.removeItem(at: aside)
        try? FileManager.default.moveItem(at: file, to: aside)
        return SavedList()
    }

    public func save(to file: URL) throws {
        try FileManager.default.createDirectory(at: file.deletingLastPathComponent(), withIntermediateDirectories: true)
        try JSONEncoder().encode(self).write(to: file, options: .atomic)
    }
}
