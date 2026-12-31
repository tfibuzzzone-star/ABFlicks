import Core
import SwiftUI

struct HomeView: View {
    @Environment(AppModel.self) private var model

    var body: some View {
        NavigationStack {
            ScrollView {
                if let home = model.home {
                    VStack(alignment: .leading, spacing: 30) {
                        Heroes(films: home.hero)
                        PosterRow(title: "In cinemas, Hyderabad", cards: home.cinemas)
                        PosterRow(title: "New on streaming", cards: home.streaming)
                        Stories(cards: home.news)
                        PosterRow(title: "Top rated by critics", cards: home.top)
                        PosterRow(title: "Essential Telugu films", cards: home.essential)
                    }
                    .padding(.bottom, 30)
                } else {
                    Waiting().containerRelativeFrame(.vertical)
                }
            }
            .ignoresSafeArea(edges: model.home == nil ? [] : .top)
            .refreshable { await model.refresh(force: true) }
            .background(Color.back)
            .toolbar(.hidden, for: .navigationBar)
            .films()
        }
    }
}

struct Heroes: View {
    let films: [Hero]
    @State private var page: String?

    var body: some View {
        ScrollView(.horizontal, showsIndicators: false) {
            LazyHStack(spacing: 0) {
                ForEach(films) { HeroPage(film: $0, on: $0.id == (page ?? films.first?.id)).containerRelativeFrame(.horizontal) }
            }
            .scrollTargetLayout()
        }
        .scrollTargetBehavior(.paging)
        .scrollPosition(id: $page)
        .sensoryFeedback(.selection, trigger: page) { old, new in (old ?? films.first?.id) != new }
        .frame(height: 560)
        .overlay(alignment: .bottom) {
            HStack(spacing: 8) {
                ForEach(films) { f in
                    let on = f.id == (page ?? films.first?.id)
                    Capsule().fill(.white.opacity(on ? 1 : 0.4)).frame(width: on ? 22 : 7, height: 7)
                }
            }
            .animation(.snappy, value: page)
            .accessibilityHidden(true)
        }
        .overlay(alignment: .topLeading) {
            Image("Logo").resizable().scaledToFit().frame(height: 34).padding(.leading, 20).padding(.top, 62).accessibilityLabel("ABFlicks")
        }
    }
}

struct HeroPage: View {
    let film: Hero
    let on: Bool

    var body: some View {
        let tint = Color(tint: film.tint) ?? .black
        ZStack(alignment: .bottom) {
            Picture(address: film.image, focus: .top).depth()
            Shine(on: on)
            LinearGradient(stops: [.init(color: tint.opacity(0.75), location: 0), .init(color: .clear, location: 0.24), .init(color: .clear, location: 0.42), .init(color: tint.opacity(0.6), location: 0.74), .init(color: .back, location: 1)], startPoint: .top, endPoint: .bottom)
            VStack(spacing: 8) {
                CardLink(card: film.card, grows: false) {
                    VStack(spacing: 8) {
                        Text(film.title).font(.system(size: 44, weight: .heavy)).minimumScaleFactor(0.6).lineLimit(2)
                        Text(film.date.isEmpty ? film.note : Days.long(film.date) + film.note.dropFirst(4)).font(.subheadline).foregroundStyle(.white.opacity(0.85))
                    }
                    .multilineTextAlignment(.center)
                    .accessibilityElement(children: .combine)
                }
                HStack(spacing: 12) {
                    if let url = URL(string: "https://www.youtube.com/watch?v=\(film.video)"), !film.video.isEmpty {
                        Link(destination: url) { Label(film.action, systemImage: "play.fill") }.buttonStyle(WhiteButton())
                    }
                    if film.film { SaveButton(card: film.card) }
                }
                .padding(.top, 8)
            }
            .padding(.horizontal, 20)
            .padding(.bottom, 30)
        }
        .clipped()
    }
}

struct Stories: View {
    let cards: [Card]

    var body: some View {
        if !cards.isEmpty {
            VStack(alignment: .leading, spacing: 12) {
                Heading("Latest news")
                ScrollView(.horizontal, showsIndicators: false) {
                    LazyHStack(alignment: .top, spacing: 12) {
                        ForEach(cards) { c in
                            CardLink(card: c) {
                                VStack(alignment: .leading, spacing: 4) {
                                    Picture(address: c.image, focus: .top).aspectRatio(16 / 9, contentMode: .fit).clipShape(.rect(cornerRadius: 14)).padding(.bottom, 4)
                                    Text(c.title).font(.subheadline.weight(.semibold)).lineLimit(2, reservesSpace: true).multilineTextAlignment(.leading)
                                    Text(c.note).font(.footnote).foregroundStyle(.secondary)
                                }
                                .contentShape(.rect)
                                .accessibilityElement(children: .combine)
                            }
                            .frame(width: 236)
                        }
                    }
                    .scrollTargetLayout()
                }
                .contentMargins(.horizontal, 20, for: .scrollContent)
                .scrollTargetBehavior(.viewAligned)
            }
        }
    }
}
