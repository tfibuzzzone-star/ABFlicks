import Core
import SwiftUI

struct DatesView: View {
    @Environment(AppModel.self) private var model

    var body: some View {
        NavigationStack {
            ScrollView {
                // Counts again every minute, so the days are right after midnight in India.
                TimelineView(.everyMinute) { clock in
                    let films = (model.home?.soon ?? []).filter { (Days.until($0.date, now: clock.date) ?? -1) >= 0 }
                    if model.home == nil {
                        Waiting()
                    } else if let first = films.first {
                        VStack(alignment: .leading, spacing: 0) {
                            NextFilm(card: first, now: clock.date).padding(.horizontal, 20).padding(.bottom, 26)
                            if films.count > 1 { Heading("Coming up").padding(.bottom, 4) }
                            ForEach(films.dropFirst()) { c in
                                FilmLine(card: c, note: Days.long(c.date)) {
                                    Text(Days.countdown(c.date, now: clock.date) ?? "").font(.subheadline.weight(.semibold))
                                    BellButton(card: c)
                                }
                            }
                        }
                        .padding(.vertical, 12)
                    } else {
                        ContentUnavailableView("No dates yet", systemImage: "calendar", description: Text("New release dates appear here as soon as they are announced."))
                    }
                }
            }
            .refreshable { await model.refresh(force: true) }
            .background(Color.back)
            .navigationTitle("Dates")
            .films()
        }
    }
}

struct NextFilm: View {
    @Environment(AppModel.self) private var model
    let card: Card
    let now: Date

    var body: some View {
        let on = model.list.reminds(card.link)
        HStack(spacing: 0) {
            VStack(alignment: .leading, spacing: 2) {
                Text(Days.long(card.date)).font(.footnote).foregroundStyle(.secondary)
                Text(card.title).font(.title2.bold()).lineLimit(2)
                Text(Days.countdown(card.date, now: now) ?? "").font(.title.bold()).foregroundStyle(Color.soon).padding(.vertical, 8)
                if (Days.until(card.date, now: now) ?? 0) > 0 {
                    Button { Task { await model.setReminder(card, !on) } } label: {
                        Label(on ? "Reminder on" : "Remind me", systemImage: on ? "bell.fill" : "bell").font(.subheadline.weight(.semibold)).foregroundStyle(on ? .black : .white).padding(.horizontal, 16).frame(minHeight: 44).background(on ? AnyShapeStyle(.white) : AnyShapeStyle(.white.opacity(0.18)), in: .capsule)
                    }
                    .buttonStyle(.plain)
                    .sensoryFeedback(.selection, trigger: on)
                }
            }
            .padding(20)
            .frame(maxWidth: .infinity, alignment: .leading)
            CardLink(card: card) { Picture(address: card.image, focus: .top).frame(width: 142).grows(corner: 0) }.accessibilityLabel("Open \(card.title)")
        }
        .frame(minHeight: 212)
        .background(LinearGradient(colors: [Color(red: 0.23, green: 0.14, blue: 0.19), .raised], startPoint: .topLeading, endPoint: .bottomTrailing))
        .clipShape(.rect(cornerRadius: 24))
    }
}
