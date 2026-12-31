import XCTest

/// Opens every screen the way a person would and keeps a picture of each.
final class ScreensTests: XCTestCase {
    let app = XCUIApplication()

    override func setUp() { continueAfterFailure = true }

    func shot(_ name: String) {
        let png = XCUIScreen.main.screenshot().pngRepresentation
        XCTAssertNoThrow(try png.write(to: URL(fileURLWithPath: "/tmp/shots/\(name).png")))
    }

    func tab(_ name: String) {
        let button = app.tabBars.buttons[name]
        XCTAssertTrue(button.waitForExistence(timeout: 10), "no \(name) tab")
        button.tap()
    }

    func see(_ words: String, _ time: TimeInterval = 15) {
        let match = app.descendants(matching: .any).matching(NSPredicate(format: "label CONTAINS[c] %@", words)).firstMatch
        XCTAssertTrue(match.waitForExistence(timeout: time), "did not see \(words)")
    }

    func testEveryScreen() throws {
        app.launch()
        see("In cinemas, Hyderabad", 40)
        sleep(4) // Pictures arrive.
        shot("1-home")
        app.swipeUp()
        sleep(3)
        shot("2-home-lower")

        tab("Dates")
        sleep(3)
        // On a release day the first film has no reminder button, so take the first one there is.
        let bell = app.buttons.matching(NSPredicate(format: "label BEGINSWITH 'Remind me'")).firstMatch
        XCTAssertTrue(bell.waitForExistence(timeout: 10), "no reminder button")
        bell.tap()
        let allow = XCUIApplication(bundleIdentifier: "com.apple.springboard").buttons["Allow"]
        if allow.waitForExistence(timeout: 8) { allow.tap() }
        let on = app.buttons.matching(NSPredicate(format: "label == 'Reminder on' OR (label BEGINSWITH 'Remind me about' AND value == 'On')")).firstMatch
        XCTAssertTrue(on.waitForExistence(timeout: 15), "the reminder did not turn on")
        shot("3-dates")

        app.open(try XCTUnwrap(URL(string: "abflicks://film?link=https%3A%2F%2Fabflicks.com%2Fmovies%2Frrr-2022%2F")))
        see("Critics, out of 5", 25)
        sleep(3)
        shot("4-film")
        let add = app.buttons["Add RRR to My List"].firstMatch
        XCTAssertTrue(add.waitForExistence(timeout: 5), "no add button")
        add.tap()
        app.swipeUp()
        sleep(2)
        shot("5-film-lower")
        app.swipeUp()
        sleep(2)
        shot("6-film-end")
        app.buttons["Close"].firstMatch.tap()

        tab("My List")
        sleep(2)
        see("RRR")
        shot("7-my-list")

        tab("Search")
        sleep(2)
        shot("8-search-start")
        let field = app.searchFields.firstMatch
        XCTAssertTrue(field.waitForExistence(timeout: 5), "no search field")
        field.tap()
        field.typeText("pushpa")
        see("Pushpa: The Rise", 20)
        sleep(2)
        shot("9-search")

        // The list has to survive closing the app.
        app.terminate()
        app.launch()
        tab("My List")
        see("RRR")
    }
}
