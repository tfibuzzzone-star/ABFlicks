import Foundation

/// One film, story or cinema listing in a row.
public struct Card: Codable, Hashable, Identifiable, Sendable {
    public var title: String
    public var note: String
    public var image: String
    public var link: String
    public var date: String
    public var film: Bool
    public var id: String { link }

    public init(title: String, note: String = "", image: String = "", link: String, date: String = "", film: Bool = true) {
        self.title = title
        self.note = note
        self.image = image
        self.link = link
        self.date = date
        self.film = film
    }
}

/// A film in the large picture at the top of Home.
public struct Hero: Codable, Hashable, Identifiable, Sendable {
    public var id: String
    public var title: String
    public var note: String
    public var image: String
    public var link: String
    public var date: String
    public var film: Bool
    public var video: String
    public var action: String
    public var tint: String

    public var card: Card { Card(title: title, note: note, image: image, link: link, date: date, film: film) }
}

public struct Home: Codable, Sendable {
    public var v: Int
    public var hero: [Hero]
    public var cinemas: [Card]
    public var soon: [Card]
    public var streaming: [Card]
    public var top: [Card]
    public var news: [Card]
    public var essential: [Card]
}

public struct Score: Codable, Hashable, Sendable {
    public var value: Double
    public var label: String
    public var text: String { String(format: "%.2f", value) }
}

public struct Review: Codable, Hashable, Sendable {
    public var outlet: String
    public var author: String
    public var score: Double
    public var link: String
}

public struct Watch: Codable, Hashable, Sendable {
    public var name: String
    public var note: String
    public var link: String
}

public struct Person: Codable, Hashable, Sendable {
    public var name: String
    public var role: String
    public var image: String
}

public struct Film: Codable, Sendable {
    public var v: Int
    public var title: String
    public var link: String
    public var date: String
    public var ottDate: String
    public var runtime: Int
    public var language: String
    public var age: String
    public var poster: String
    public var backdrop: String
    public var tint: String
    public var trailer: String
    public var story: [String]
    public var genres: [String]
    public var scores: [Score]
    public var reviews: [Review]
    public var watch: [Watch]
    public var people: [Person]
    public var like: [Card]

    enum CodingKeys: String, CodingKey {
        case v, title, link, date, runtime, language, age, poster, backdrop, tint, trailer, story, genres, scores, reviews, watch, people, like
        case ottDate = "ott_date"
    }

    /// "2022 · 3h 2m · Telugu · Action, Drama"
    public var facts: String {
        var parts = [String]()
        if date.count >= 4 { parts.append(String(date.prefix(4))) }
        if runtime > 0 { parts.append(runtime < 60 ? "\(runtime)m" : runtime % 60 == 0 ? "\(runtime / 60)h" : "\(runtime / 60)h \(runtime % 60)m") }
        if !language.isEmpty { parts.append(language) }
        if !genres.isEmpty { parts.append(genres.prefix(2).joined(separator: ", ")) }
        return parts.joined(separator: " · ")
    }

    public var card: Card { Card(title: title, note: String(date.prefix(4)), image: poster, link: link, date: date) }
}

public struct Found: Codable, Sendable {
    public var v: Int
    public var films: [Card]
}
