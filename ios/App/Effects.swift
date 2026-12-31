import Core
import SwiftUI

// Depth, light and movement. Nothing here may change the size or place of anything on a screen,
// and everything that moves stays still when Reduce Motion is on.

// MARK: Depth

private struct Depth: ViewModifier {
    @Environment(\.accessibilityReduceMotion) private var still

    func body(content: Content) -> some View {
        let still = still
        content.visualEffect { picture, place in
            // The picture follows at a slower speed than the page, so it seems to lie behind the words.
            let up = min(place.frame(in: .scrollView(axis: .vertical)).minY, 0)
            let side = place.frame(in: .scrollView(axis: .horizontal)).minX
            return picture.offset(x: still ? 0 : -side * 0.3, y: still ? 0 : -up * 0.25)
        }
    }
}

// MARK: Light

/// One band of light that crosses the picture when it comes into view.
struct Shine: View {
    @Environment(\.accessibilityReduceMotion) private var still
    let on: Bool
    @State private var crossed = false

    var body: some View {
        GeometryReader { g in
            LinearGradient(colors: [.clear, .white.opacity(0.22), .clear], startPoint: .leading, endPoint: .trailing)
                .frame(width: g.size.width * 0.6, height: g.size.height * 1.4)
                .rotationEffect(.degrees(18))
                .position(x: g.size.width * (crossed ? 1.7 : -0.7), y: g.size.height / 2)
        }
        .blendMode(.plusLighter)
        .opacity(still ? 0 : 1)
        .allowsHitTesting(false)
        .accessibilityHidden(true)
        .onChange(of: on, initial: true) {
            guard on, !still else {
                crossed = false
                return
            }
            withAnimation(.easeInOut(duration: 1.8).delay(0.7)) { crossed = true }
        }
    }
}

/// The film's own poster, blurred until only its colours are left.
struct Glow: View {
    let address: String

    var body: some View {
        Color.clear
            .overlay { Picture(address: address).blur(radius: 60, opaque: true).saturation(1.4) }
            .clipped()
            .overlay(Color.black.opacity(0.42)) // Keeps white words easy to read on pale posters.
            .mask(LinearGradient(stops: [.init(color: .white, location: 0), .init(color: .white.opacity(0.8), location: 0.45), .init(color: .clear, location: 1)], startPoint: .top, endPoint: .bottom))
            .allowsHitTesting(false)
            .accessibilityHidden(true)
    }
}

// MARK: Opening a film

/// A film and the picture it was opened from. One film can be in several rows, so the film alone is not enough.
struct Opening: Hashable {
    let card: Card
    let from: UUID?
}

private struct RoomKey: EnvironmentKey { static let defaultValue: Namespace.ID? = nil }
private struct FromKey: EnvironmentKey { static let defaultValue: UUID? = nil }

extension EnvironmentValues {
    /// The space a poster grows in. Each tab has its own.
    var room: Namespace.ID? {
        get { self[RoomKey.self] }
        set { self[RoomKey.self] = newValue }
    }
    var from: UUID? {
        get { self[FromKey.self] }
        set { self[FromKey.self] = newValue }
    }
}

private struct Films: ViewModifier {
    @Environment(\.accessibilityReduceMotion) private var still
    @Namespace private var room

    func body(content: Content) -> some View {
        content
            .environment(\.room, room)
            .navigationDestination(for: Opening.self) { o in
                let page = FilmView(card: o.card).environment(\.room, room)
                if #available(iOS 18, *), let from = o.from, !still {
                    page.navigationTransition(.zoom(sourceID: from, in: room))
                } else {
                    page
                }
            }
    }
}

private struct Grows: ViewModifier {
    @Environment(\.room) private var room
    @Environment(\.from) private var from
    let corner: CGFloat

    func body(content: Content) -> some View {
        if #available(iOS 18, *), let room, let from {
            content.matchedTransitionSource(id: from, in: room) { $0.clipShape(.rect(cornerRadius: corner)) }
        } else {
            content
        }
    }
}

extension View {
    func depth() -> some View { modifier(Depth()) }
    /// Film pages open from any screen that has this.
    func films() -> some View { modifier(Films()) }
    /// Marks the picture that grows into the film page. Use it inside a CardLink.
    func grows(corner: CGFloat) -> some View { modifier(Grows(corner: corner)) }
}
