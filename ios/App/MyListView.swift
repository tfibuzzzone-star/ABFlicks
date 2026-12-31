import Core
import SwiftUI

struct MyListView: View {
    enum Part: String, CaseIterable { case all = "All", coming = "Coming soon", watch = "To watch" }

    @Environment(AppModel.self) private var model
    @State private var part = Part.all

    private var films: [Saved] {
        switch part {
        case .all: model.list.films
        case .coming: model.list.coming()
        case .watch: model.list.toWatch()
        }
    }

    var body: some View {
        NavigationStack {
            ScrollView {
                if model.list.films.isEmpty {
                    ContentUnavailableView {
                        Label("Your list is empty", systemImage: "bookmark")
                    } description: {
                        Text("Tap + on any film to keep it here. Your list stays on this iPhone and opens without internet.")
                    } actions: {
                        Button("Find films") { model.tab = .home }.buttonStyle(WhiteButton())
                    }
                    .padding(.top, 60)
                } else {
                    VStack(alignment: .leading, spacing: 18) {
                        Label("Saved on this iPhone. Opens without internet.", systemImage: "checkmark").font(.footnote).foregroundStyle(.secondary)
                        Picker("Show", selection: $part) { ForEach(Part.allCases, id: \.self) { Text($0.rawValue) } }.pickerStyle(.segmented).sensoryFeedback(.selection, trigger: part)
                        if films.isEmpty {
                            Text(part == .coming ? "No upcoming films in your list." : "No released films in your list.").foregroundStyle(.secondary).frame(maxWidth: .infinity, minHeight: 200)
                        }
                        LazyVGrid(columns: Array(repeating: GridItem(.flexible(), spacing: 12, alignment: .top), count: 3), spacing: 18) {
                            ForEach(films) { f in
                                Poster(card: f.card, note: Days.countdown(f.card.date) ?? String(f.card.date.prefix(4)))
                                    .contextMenu { Button("Remove from My List", systemImage: "trash", role: .destructive) { withAnimation { model.toggle(f.card) } } }
                            }
                        }
                    }
                    .padding(20)
                }
            }
            .background(Color.back)
            .navigationTitle("My List")
            .films()
        }
    }
}
