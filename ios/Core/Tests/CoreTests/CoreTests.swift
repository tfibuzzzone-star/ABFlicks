import XCTest
@testable import Core

final class CoreTests: XCTestCase {
    func fixture(_ name: String) throws -> Data {
        try Data(contentsOf: XCTUnwrap(Bundle.module.url(forResource: name, withExtension: "json", subdirectory: "Fixtures")))
    }
    /// A moment given in world time.
    func at(_ s: String) throws -> Date { try XCTUnwrap(ISO8601DateFormatter().date(from: s)) }

    // Real answers from the site
    func testReadsTheRealFeed() throws {
        let h = try Feed.read(Home.self, from: fixture("home"))
        XCTAssertFalse(h.hero.isEmpty)
        XCTAssertTrue(h.soon.allSatisfy { Days.date($0.date) != nil })
        XCTAssertTrue(h.cinemas.contains { !$0.film }, "ticket pages open on the web")
        let f = try Feed.read(Film.self, from: fixture("film"))
        XCTAssertEqual(f.facts, "2022 · 3h 2m · Telugu · Action, Drama")
        XCTAssertEqual(f.scores.first?.text, "3.42")
        XCTAssertEqual(try Feed.read(Found.self, from: fixture("search")).films.first?.title, "RRR")
    }
    func testNewerAndBrokenAnswers() {
        XCTAssertThrowsError(try Feed.read(Found.self, from: Data(#"{"v":2,"films":[]}"#.utf8))) { XCTAssertEqual($0 as? FeedError, .tooNew) }
        for s in ["", "<html>", #"{"v":1}"#] { XCTAssertThrowsError(try Feed.read(Found.self, from: Data(s.utf8))) { XCTAssertEqual($0 as? FeedError, .failed) } }
    }

    // Addresses
    func testAddresses() {
        let f = Feed()
        XCTAssertEqual(f.homeURL().absoluteString, "https://abflicks.com/?abflicks_app=home")
        XCTAssertEqual(f.filmURL("https://abflicks.com/movies/rrr-2022/")?.absoluteString, "https://abflicks.com/movies/rrr-2022/?abflicks_app=film")
        XCTAssertEqual(f.searchURL("a+b & c").absoluteString, "https://abflicks.com/?abflicks_app=search&q=a%2Bb%20%26%20c")
        for bad in ["http://abflicks.com/movies/x/", "https://evil.com/movies/x/", "https://abflicks.com.evil.com/movies/x/", "https://abflicks.com@evil.com/movies/x/", "https://abflicks.com/about/", "https://abflicks.com/movies/", "javascript:alert(1)", ""] {
            XCTAssertNil(f.filmURL(bad), bad)
        }
    }

    // Days, on India time
    func testDays() throws {
        let now = try at("2026-12-23T12:00:00Z")
        XCTAssertEqual(Days.countdown("2026-12-23", now: now), "Today")
        XCTAssertEqual(Days.countdown("2026-12-24", now: now), "Tomorrow")
        XCTAssertEqual(Days.countdown("2027-01-01", now: now), "9 days")
        XCTAssertEqual(Days.countdown("2027-04-07", now: now), "105 days")
        XCTAssertNil(Days.countdown("2026-12-22", now: now))
        // 18:30 world time is already the next day in India.
        XCTAssertEqual(Days.countdown("2026-12-24", now: try at("2026-12-23T18:29:59Z")), "Tomorrow")
        XCTAssertEqual(Days.countdown("2026-12-24", now: try at("2026-12-23T18:30:00Z")), "Today")
        XCTAssertEqual(Days.long("2027-01-01"), "1 January 2027")
        for bad in ["", "2026", "2026-02-30", "2026-13-01", "26-1-1", "abcd-ef-gh"] { XCTAssertNil(Days.date(bad), bad) }
    }

    // My List
    let mysaa = Card(title: "Mysaa", link: "https://abflicks.com/movies/mysaa-2026/", date: "2027-01-01")
    let rrr = Card(title: "RRR", link: "https://abflicks.com/movies/rrr-2022/", date: "2022-03-25")

    func testListAndReminder() throws {
        let now = try at("2026-12-23T12:00:00Z")
        var l = SavedList()
        l.toggle(rrr); l.setReminder(mysaa, true)
        XCTAssertTrue(l.has(mysaa.link) && l.reminds(mysaa.link))
        XCTAssertEqual(l.coming(now: now).map(\.card.title), ["Mysaa"])
        XCTAssertEqual(l.toWatch(now: now).map(\.card.title), ["RRR"])
        l.setReminder(mysaa, false)
        XCTAssertTrue(l.has(mysaa.link) && !l.reminds(mysaa.link))
        l.toggle(mysaa)
        XCTAssertFalse(l.has(mysaa.link))
        l.setReminder(mysaa, false)
        XCTAssertFalse(l.has(mysaa.link))
    }
    func testMovedDateIsTakenOver() {
        var l = SavedList(); l.setReminder(mysaa, true)
        var moved = mysaa; moved.date = "2027-02-05"
        XCTAssertTrue(l.update(from: [moved]))
        XCTAssertFalse(l.update(from: [moved]))
        moved.date = ""
        XCTAssertFalse(l.update(from: [moved]), "a missing date never wipes a known one")
        XCTAssertTrue(l.reminds(mysaa.link))
    }
    func testFile() throws {
        let dir = FileManager.default.temporaryDirectory.appendingPathComponent(UUID().uuidString)
        defer { try? FileManager.default.removeItem(at: dir) }
        let file = dir.appendingPathComponent("list.json")
        XCTAssertEqual(SavedList.load(from: file), SavedList())
        var l = SavedList(); l.toggle(rrr, now: Date(timeIntervalSince1970: 1)); try l.save(to: file)
        XCTAssertEqual(SavedList.load(from: file), l)
        try Data("broken".utf8).write(to: file)
        XCTAssertEqual(SavedList.load(from: file), SavedList())
        XCTAssertEqual(try String(contentsOf: dir.appendingPathComponent("list.unreadable.json"), encoding: .utf8), "broken")
    }

    // Reminders
    func testPlan() throws {
        var l = SavedList(); l.setReminder(mysaa, true); l.setReminder(rrr, true)
        let p = Reminders.plan(l, now: try at("2026-12-23T12:00:00Z"))
        XCTAssertEqual(p.map(\.title), ["Mysaa releases tomorrow", "Mysaa is out today"])
        XCTAssertEqual(p.map(\.at), [try at("2026-12-31T04:30:00Z"), try at("2027-01-01T03:30:00Z")])
        XCTAssertEqual(Reminders.plan(l, now: try at("2026-12-31T05:00:00Z")).map(\.title), ["Mysaa is out today"])
        XCTAssertEqual(Reminders.plan(l, now: try at("2027-01-01T04:00:00Z")), [])
    }
    func testPlanStaysUnderTheLimit() throws {
        var l = SavedList()
        for i in 0..<80 { l.setReminder(Card(title: "F\(i)", link: "https://abflicks.com/movies/f\(i)/", date: "2027-03-\(String(format: "%02d", i % 28 + 1))"), true) }
        let p = Reminders.plan(l, now: try at("2026-12-23T12:00:00Z"))
        XCTAssertEqual(p.count, 60)
        XCTAssertEqual(p, p.sorted { ($0.at, $0.id) < ($1.at, $1.id) })
        XCTAssertEqual(Set(p.map(\.id)).count, 60)
    }
}
