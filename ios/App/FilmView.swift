import Core
import SwiftUI

struct FilmView: View {
    @Environment(AppModel.self) private var model
    @Environment(\.dismiss) private var dismiss
    let card: Card
    @State private var film: Film?
    @State private var problem: String?
    @State private var allReviews = false

    private var shown: Card {
        guard let film else { return card }
        // The address stays the one it was opened with, so My List recognises it.
        return Card(title: film.title, note: String(film.date.prefix(4)), image: film.poster.isEmpty ? card.image : film.poster, link: card.link, date: film.date.isEmpty ? card.date : film.date)
    }

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 26) {
                top
                if let film {
                    details(film)
                } else if let problem {
                    ContentUnavailableView {
                        Label("Can’t open this film", systemImage: "wifi.slash")
                    } description: {
                        Text(problem)
                    } actions: {
                        Button("Try again") { Task { await load() } }.buttonStyle(WhiteButton())
                    }
                } else {
                    ProgressView().frame(maxWidth: .infinity, minHeight: 160)
                }
            }
            .padding(.bottom, 30)
        }
        .background(alignment: .top) {
            LinearGradient(colors: [(Color(tint: film?.tint ?? "") ?? .raised).opacity(0.75), .back], startPoint: .top, endPoint: .bottom)
                .overlay { Glow(address: card.image.isEmpty ? shown.image : card.image) }
                .frame(height: 560).ignoresSafeArea()
        }
        .background(Color.back)
        .navigationBarTitleDisplayMode(.inline)
        .toolbar(.visible, for: .navigationBar) // Home hides its own.
        .toolbarBackground(.hidden, for: .navigationBar)
        .toolbar {
            if model.opened?.link == card.link {
                ToolbarItem(placement: .topBarLeading) { Button("Close", systemImage: "xmark") { dismiss() } }
            }
            if let url = URL(string: film?.link ?? card.link) {
                ToolbarItem(placement: .topBarTrailing) { ShareLink(item: url) }
            }
        }
        .task { if film == nil { await load() } }
    }

    private func load() async {
        problem = nil
        do {
            let f = try await model.feed.film(card.link)
            film = f
            model.learned(f, from: card.link)
        } catch FeedError.notFound {
            problem = "This film is no longer on ABFlicks."
        } catch FeedError.tooNew {
            problem = "Please update ABFlicks in the App Store."
        } catch {
            if !Task.isCancelled { problem = "Check your internet and try again." }
        }
    }

    private var top: some View {
        VStack(spacing: 10) {
            Picture(address: shown.image, name: shown.title)
                .frame(width: 170, height: 255)
                .clipShape(.rect(cornerRadius: 16))
                .shadow(color: .black.opacity(0.5), radius: 22, y: 14)
                .padding(.bottom, 6)
            Text(shown.title).font(.largeTitle.weight(.heavy)).multilineTextAlignment(.center).accessibilityAddTraits(.isHeader)
            if let facts = film?.facts, !facts.isEmpty {
                Text(facts).font(.subheadline).foregroundStyle(.white.opacity(0.8)).multilineTextAlignment(.center)
            }
            if let left = Days.countdown(shown.date) {
                Text(left == "Today" ? "Out today" : "\(Days.long(shown.date)) · \(left)").font(.headline).foregroundStyle(Color.soon)
            }
            HStack(spacing: 12) {
                if let id = film?.trailer, !id.isEmpty, let url = URL(string: "https://www.youtube.com/watch?v=\(id)") {
                    Link(destination: url) { Label("Trailer", systemImage: "play.fill") }.buttonStyle(WhiteButton())
                }
                SaveButton(card: shown)
                if (Days.until(shown.date) ?? 0) > 0 { BellButton(card: shown, glass: true) }
            }
            .padding(.top, 6)
        }
        .frame(maxWidth: .infinity)
        .padding(.horizontal, 20)
    }

    @ViewBuilder
    private func details(_ film: Film) -> some View {
        if !film.scores.isEmpty {
            HStack {
                ForEach(film.scores, id: \.self) { s in
                    VStack(spacing: 2) {
                        Text(s.text).font(.title.bold())
                        Text("\(s.label), out of 5").font(.footnote).foregroundStyle(.secondary)
                    }
                    .frame(maxWidth: .infinity)
                    .accessibilityElement(children: .combine)
                }
            }
            .padding(.vertical, 14)
            .overlay(alignment: .top) { Color.white.opacity(0.13).frame(height: 1) }
            .overlay(alignment: .bottom) { Color.white.opacity(0.13).frame(height: 1) }
            .padding(.horizontal, 20)
        }
        if !film.story.isEmpty {
            VStack(alignment: .leading, spacing: 10) { ForEach(film.story, id: \.self) { Text($0) } }
                .foregroundStyle(.white.opacity(0.88))
                .padding(.horizontal, 20)
        }
        if !film.watch.isEmpty {
            VStack(alignment: .leading, spacing: 12) {
                Heading("Where to watch")
                VStack(spacing: 0) {
                    ForEach(film.watch, id: \.self) { w in
                        HStack {
                            VStack(alignment: .leading, spacing: 2) {
                                Text(w.name).font(.body.weight(.semibold))
                                if !w.note.isEmpty { Text(w.note).font(.footnote).foregroundStyle(.secondary) }
                            }
                            Spacer()
                            if let url = URL(string: w.link), url.scheme == "https" {
                                Link("Open", destination: url).font(.subheadline.weight(.semibold)).padding(.horizontal, 17).frame(minHeight: 44).background(.white.opacity(0.14), in: .capsule).accessibilityLabel("Open \(w.name)")
                            }
                        }
                        .padding(.horizontal, 16)
                        .padding(.vertical, 8)
                        if w != film.watch.last { Color.white.opacity(0.09).frame(height: 1).padding(.leading, 16) }
                    }
                }
                .background(Color.raised, in: .rect(cornerRadius: 18))
                .padding(.horizontal, 20)
            }
        }
        if !film.reviews.isEmpty {
            VStack(alignment: .leading, spacing: 4) {
                Heading("What critics say")
                ForEach(allReviews ? film.reviews : Array(film.reviews.prefix(4)), id: \.self) { r in review(r) }
                if film.reviews.count > 4, !allReviews {
                    Button("See all \(film.reviews.count) reviews") { withAnimation { allReviews = true } }.font(.subheadline.weight(.semibold)).frame(minHeight: 44).padding(.horizontal, 20)
                }
            }
        }
        if !film.people.isEmpty {
            VStack(alignment: .leading, spacing: 12) {
                Heading("Cast and crew")
                ScrollView(.horizontal, showsIndicators: false) {
                    // Not lazy: a lazy row takes its height from the first person and cuts longer names.
                    HStack(alignment: .top, spacing: 14) {
                        ForEach(film.people, id: \.self) { p in
                            VStack(spacing: 4) {
                                Picture(address: p.image, name: String(p.name.prefix(1)), focus: .top).frame(width: 76, height: 76).clipShape(.circle).padding(.bottom, 3)
                                Text(p.name).font(.footnote.weight(.semibold)).lineLimit(2)
                                Text(p.role).font(.caption).foregroundStyle(.secondary).lineLimit(2)
                            }
                            .multilineTextAlignment(.center)
                            .frame(width: 96)
                            .accessibilityElement(children: .combine)
                        }
                    }
                }
                .contentMargins(.horizontal, 20, for: .scrollContent)
            }
        }
        PosterRow(title: "You might also like", cards: film.like)
    }

    @ViewBuilder
    private func review(_ r: Review) -> some View {
        let line = HStack {
            VStack(alignment: .leading, spacing: 2) {
                Text(r.outlet).font(.body.weight(.semibold))
                if !r.author.isEmpty { Text(r.author).font(.footnote).foregroundStyle(.secondary) }
            }
            Spacer()
            Text("\(r.score.formatted()) / 5").font(.body.weight(.semibold)).monospacedDigit()
        }
        .padding(.horizontal, 20)
        .frame(minHeight: 54)
        .contentShape(.rect)
        .accessibilityElement(children: .combine)
        if let url = URL(string: r.link), url.scheme == "https" { Link(destination: url) { line }.buttonStyle(.plain) } else { line }
    }
}
