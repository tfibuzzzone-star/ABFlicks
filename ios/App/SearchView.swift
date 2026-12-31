import Core
import SwiftUI

struct SearchView: View {
    @Environment(AppModel.self) private var model
    @State private var words = ""
    @State private var films = [Card]()
    @State private var answered = ""
    @State private var problem = false

    private var asked: String { words.trimmingCharacters(in: .whitespacesAndNewlines) }

    var body: some View {
        NavigationStack {
            ScrollView {
                if asked.isEmpty {
                    if let home = model.home {
                        PosterRow(title: "Essential Telugu films", cards: home.essential).padding(.vertical, 16)
                        PosterRow(title: "Top rated by critics", cards: home.top)
                    }
                } else if problem {
                    ContentUnavailableView("Can’t search right now", systemImage: "wifi.slash", description: Text("Check your internet and try again.")).padding(.top, 40)
                } else if films.isEmpty, answered == asked {
                    ContentUnavailableView.search(text: asked).padding(.top, 40)
                } else {
                    LazyVStack(spacing: 0) {
                        ForEach(films) { c in
                            FilmLine(card: c, note: c.note) { Image(systemName: "chevron.right").font(.footnote.weight(.semibold)).foregroundStyle(.tertiary).accessibilityHidden(true) }
                        }
                    }
                }
            }
            .scrollDismissesKeyboard(.immediately)
            .background(Color.back)
            .navigationTitle("Search")
            .searchable(text: $words, placement: .navigationBarDrawer(displayMode: .always), prompt: "Telugu films")
            .autocorrectionDisabled()
            .task(id: asked) { await search() }
            .films()
        }
    }

    /// Waits for a short pause in typing. A newer question cancels this one.
    private func search() async {
        problem = false
        let q = asked
        guard !q.isEmpty else {
            films = []
            answered = ""
            return
        }
        do {
            try await Task.sleep(for: .milliseconds(300))
            let found = try await model.feed.search(q)
            try Task.checkCancellation()
            films = found
            answered = q
        } catch {
            if !Task.isCancelled { problem = true }
        }
    }
}
