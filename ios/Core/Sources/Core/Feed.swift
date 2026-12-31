import Foundation
#if canImport(FoundationNetworking)
import FoundationNetworking
#endif

public enum FeedError: Error, Equatable {
    case notFound
    case tooNew // The site speaks a newer language than this version of the app.
    case failed
}

/// Reads the site's app feed.
public struct Feed: Sendable {
    public static let version = 1
    public var site: URL

    public init(site: URL = URL(string: "https://abflicks.com/")!) {
        self.site = site
    }

    public func homeURL() -> URL { Self.asking(site, [URLQueryItem(name: "abflicks_app", value: "home")]) }

    public func searchURL(_ words: String) -> URL {
        Self.asking(site, [URLQueryItem(name: "abflicks_app", value: "search"), URLQueryItem(name: "q", value: words)])
    }

    /// Only film pages on our own site, over a secure connection. Links can also arrive from outside the app.
    public func filmURL(_ link: String) -> URL? {
        guard let c = URLComponents(string: link), c.scheme == "https", c.host == site.host, c.user == nil, c.port == nil else { return nil }
        let path = c.path.split(separator: "/")
        guard path.count == 2, path[0] == "movies", let clean = URL(string: "https://\(site.host!)/movies/\(c.percentEncodedPath.split(separator: "/")[1])/") else { return nil }
        return Self.asking(clean, [URLQueryItem(name: "abflicks_app", value: "film")])
    }

    private struct Version: Decodable { var v: Int }

    static func asking(_ url: URL, _ items: [URLQueryItem]) -> URL {
        var c = URLComponents(url: url, resolvingAgainstBaseURL: false)!
        c.queryItems = items
        // A plus sign would be read as a space by the site.
        c.percentEncodedQuery = c.percentEncodedQuery?.replacingOccurrences(of: "+", with: "%2B")
        return c.url!
    }

    public static func read<T: Decodable>(_ type: T.Type, from data: Data) throws -> T {
        guard let v = try? JSONDecoder().decode(Version.self, from: data) else { throw FeedError.failed }
        guard v.v <= version else { throw FeedError.tooNew }
        do { return try JSONDecoder().decode(type, from: data) } catch { throw FeedError.failed }
    }

    public func home() async throws -> (Home, Data) {
        let data = try await load(homeURL())
        return (try Self.read(Home.self, from: data), data)
    }

    public func film(_ link: String) async throws -> Film {
        guard let url = filmURL(link) else { throw FeedError.notFound }
        return try Self.read(Film.self, from: try await load(url))
    }

    public func search(_ words: String) async throws -> [Card] {
        try Self.read(Found.self, from: try await load(searchURL(words))).films
    }

    func load(_ url: URL) async throws -> Data {
        var ask = URLRequest(url: url, timeoutInterval: 20)
        ask.setValue("application/json", forHTTPHeaderField: "Accept")
        let (data, answer) = try await URLSession.shared.data(for: ask)
        switch (answer as? HTTPURLResponse)?.statusCode ?? 0 {
        case 200: return data
        case 404: throw FeedError.notFound
        default: throw FeedError.failed
        }
    }
}
