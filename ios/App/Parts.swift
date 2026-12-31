import Core
import SwiftUI

extension Color {
    static let back = Color("Back")
    static let raised = Color(red: 0.11, green: 0.11, blue: 0.13)
    static let soon = Color(red: 1, green: 0.35, blue: 0.43)

    /// "101,69,45" from the site.
    init?(tint: String) {
        let c = tint.split(separator: ",").compactMap { Double($0.trimmingCharacters(in: .whitespaces)) }
        guard c.count == 3, c.allSatisfy({ (0...255).contains($0) }) else { return nil }
        self.init(red: c[0] / 255, green: c[1] / 255, blue: c[2] / 255)
    }
}

struct WhiteButton: ButtonStyle {
    func makeBody(configuration: Configuration) -> some View {
        configuration.label
            .font(.body.weight(.semibold))
            .foregroundStyle(.black)
            .padding(.horizontal, 24)
            .frame(minHeight: 50)
            .background(.white, in: .capsule)
            .opacity(configuration.isPressed ? 0.75 : 1)
            .sensoryFeedback(.impact(weight: .light), trigger: configuration.isPressed) { _, pressed in pressed }
    }
}

struct RoundButton: ButtonStyle {
    var on = false
    var glass = false // Blurs what is behind it. Only for buttons that lie on a picture or its colours.
    func makeBody(configuration: Configuration) -> some View {
        configuration.label
            .font(.body.weight(.semibold))
            .foregroundStyle(on ? .black : .white)
            .frame(width: 50, height: 50)
            .background(on ? AnyShapeStyle(.white) : AnyShapeStyle(.white.opacity(0.18)), in: .circle)
            .background { if glass, !on { Circle().fill(.ultraThinMaterial) } }
            .opacity(configuration.isPressed ? 0.75 : 1)
    }
}

struct SaveButton: View {
    @Environment(AppModel.self) private var model
    let card: Card

    var body: some View {
        let saved = model.list.has(card.link)
        Button { model.toggle(card) } label: {
            Image(systemName: saved ? "bookmark.fill" : "plus").contentTransition(.symbolEffect(.replace))
        }
        .buttonStyle(RoundButton(glass: true))
        .sensoryFeedback(.selection, trigger: saved)
        .accessibilityLabel(saved ? "Remove \(card.title) from My List" : "Add \(card.title) to My List")
    }
}

struct BellButton: View {
    @Environment(AppModel.self) private var model
    let card: Card
    var glass = false

    var body: some View {
        let on = model.list.reminds(card.link)
        Button { Task { await model.setReminder(card, !on) } } label: {
            Image(systemName: on ? "bell.fill" : "bell").contentTransition(.symbolEffect(.replace))
        }
        .buttonStyle(RoundButton(on: on, glass: glass))
        .sensoryFeedback(.selection, trigger: on)
        .accessibilityLabel("Remind me about \(card.title)")
        .accessibilityValue(on ? "On" : "Off")
    }
}

/// Opens a film in the app and everything else, such as tickets and stories, on the web.
struct CardLink<Content: View>: View {
    let card: Card
    var grows = true
    @State private var id = UUID()
    @ViewBuilder var content: Content

    var body: some View {
        if card.film {
            NavigationLink(value: Opening(card: card, from: grows ? id : nil)) { content.environment(\.from, id) }.buttonStyle(.plain)
        } else if let url = URL(string: card.link), url.scheme == "https" {
            Link(destination: url) { content }.buttonStyle(.plain)
        } else {
            content
        }
    }
}

struct Poster: View {
    let card: Card
    var note: String?

    var body: some View {
        CardLink(card: card) {
            VStack(alignment: .leading, spacing: 3) {
                Picture(address: card.image, name: card.title)
                    .aspectRatio(2 / 3, contentMode: .fit)
                    .clipShape(.rect(cornerRadius: 13))
                    .grows(corner: 13)
                    .padding(.bottom, 4)
                Text(card.title).font(.subheadline.weight(.semibold)).lineLimit(1)
                Text(note ?? card.note).font(.footnote).foregroundStyle(.secondary).lineLimit(1)
            }
            .contentShape(.rect)
            .accessibilityElement(children: .combine)
        }
    }
}

struct Heading: View {
    let text: String
    init(_ text: String) { self.text = text }

    var body: some View {
        Text(text).font(.title3.bold()).padding(.horizontal, 20).accessibilityAddTraits(.isHeader)
    }
}

/// Shows three posters and a quarter of the next, on every phone size, so people know to swipe.
struct PosterRow: View {
    let title: String
    let cards: [Card]
    private let shown: CGFloat = 3.25, gap: CGFloat = 12, edge: CGFloat = 20

    var body: some View {
        if !cards.isEmpty {
            VStack(alignment: .leading, spacing: 12) {
                Heading(title)
                ScrollView(.horizontal, showsIndicators: false) {
                    LazyHStack(alignment: .top, spacing: gap) {
                        ForEach(cards) { card in
                            // The width given here leaves out both edges; the last poster runs into the right one.
                            Poster(card: card).containerRelativeFrame(.horizontal) { width, _ in
                                (width + edge - gap * shown.rounded(.down)) / shown
                            }
                        }
                    }
                    .scrollTargetLayout()
                }
                .contentMargins(.horizontal, edge, for: .scrollContent)
                .scrollTargetBehavior(.viewAligned)
            }
        }
    }
}

struct FilmLine<Trailing: View>: View {
    let card: Card
    let note: String
    @ViewBuilder var trailing: Trailing

    var body: some View {
        HStack(spacing: 14) {
            CardLink(card: card) {
                HStack(spacing: 14) {
                    Picture(address: card.image).frame(width: 46, height: 69).clipShape(.rect(cornerRadius: 9)).grows(corner: 9)
                    VStack(alignment: .leading, spacing: 3) {
                        Text(card.title).font(.body.weight(.semibold)).lineLimit(2)
                        if !note.isEmpty { Text(note).font(.footnote).foregroundStyle(.secondary) }
                    }
                    Spacer(minLength: 0)
                }
                .contentShape(.rect)
                .accessibilityElement(children: .combine)
            }
            trailing
        }
        .padding(.vertical, 9)
        .overlay(alignment: .bottom) { Color.white.opacity(0.09).frame(height: 1) }
        .padding(.horizontal, 20)
    }
}

/// Shown only when there is nothing saved to show instead.
struct Waiting: View {
    @Environment(AppModel.self) private var model

    var body: some View {
        if let problem = model.problem {
            ContentUnavailableView {
                Label("Nothing to show yet", systemImage: "wifi.slash")
            } description: {
                Text(problem)
            } actions: {
                Button("Try again") { Task { await model.refresh(force: true) } }.buttonStyle(WhiteButton())
            }
        } else {
            ProgressView().controlSize(.large).frame(maxWidth: .infinity, minHeight: 400)
        }
    }
}
