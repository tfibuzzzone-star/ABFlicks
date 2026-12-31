import CryptoKit
import Foundation

/// Files the app and its widget share.
enum Place {
    static let group = "group.com.abflicks.app"

    static var folder: URL {
        FileManager.default.containerURL(forSecurityApplicationGroupIdentifier: group) ?? URL.applicationSupportDirectory
    }
    static var list: URL { folder.appending(path: "list.json") }
    static var home: URL { folder.appending(path: "home.json") }

    static func poster(_ address: String) -> URL {
        let name = SHA256.hash(data: Data(address.utf8)).map { String(format: "%02x", $0) }.joined()
        return folder.appending(path: "posters/\(name)")
    }

    /// The link the widget and reminders use to open a film in the app.
    static func open(_ film: String) -> URL? {
        var c = URLComponents()
        c.scheme = "abflicks"
        c.host = "film"
        c.queryItems = [URLQueryItem(name: "link", value: film)]
        return c.url
    }
    static func film(from url: URL) -> String? {
        guard url.scheme == "abflicks", url.host() == "film" else { return nil }
        return URLComponents(url: url, resolvingAgainstBaseURL: false)?.queryItems?.first { $0.name == "link" }?.value
    }
}
