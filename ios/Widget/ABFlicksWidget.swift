import Core
import SwiftUI
import UIKit
import WidgetKit

struct Countdown: TimelineEntry {
    let date: Date
    var film: Card?
    var poster: UIImage?
}

struct Provider: TimelineProvider {
    func placeholder(in context: Context) -> Countdown {
        Countdown(date: .now, film: Card(title: "Your next film", link: "", date: "2027-01-01"))
    }

    func getSnapshot(in context: Context, completion: @escaping (Countdown) -> Void) {
        completion(entry(.now))
    }

    /// One picture now, and a new one after each midnight in India for a week.
    func getTimeline(in context: Context, completion: @escaping (Timeline<Countdown>) -> Void) {
        let today = Days.calendar.startOfDay(for: .now)
        let days = (1...7).compactMap { Days.calendar.date(byAdding: .day, value: $0, to: today) }
        completion(Timeline(entries: ([.now] + days).map(entry), policy: .atEnd))
    }

    /// The nearest film in My List, or else the nearest film on the site.
    private func entry(_ date: Date) -> Countdown {
        var film = SavedList.load(from: Place.list).coming(now: date).first?.card
        if film == nil, let data = try? Data(contentsOf: Place.home), let home = try? Feed.read(Home.self, from: data) {
            film = home.soon.first { (Days.until($0.date, now: date) ?? -1) >= 0 }
        }
        let poster = film.flatMap { try? Data(contentsOf: Place.poster($0.image)) }.flatMap(UIImage.init(data:))
        return Countdown(date: date, film: film, poster: poster)
    }
}

struct CountdownView: View {
    @Environment(\.widgetFamily) private var family
    let entry: Countdown

    var body: some View {
        Group {
            if let film = entry.film {
                let left = Days.until(film.date, now: entry.date) ?? 0
                switch family {
                case .accessoryInline:
                    Text("\(film.title): \(Days.countdown(film.date, now: entry.date) ?? "")")
                case .accessoryRectangular:
                    VStack(alignment: .leading) {
                        Text(film.title).font(.headline).lineLimit(1)
                        Text(left > 1 ? "\(left) days to go" : Days.countdown(film.date, now: entry.date) ?? "")
                    }
                    .frame(maxWidth: .infinity, alignment: .leading)
                default:
                    HStack(spacing: 0) {
                        if family == .systemMedium, let poster = entry.poster {
                            Color.clear.overlay { Image(uiImage: poster).resizable().scaledToFill() }.frame(width: 116).clipped()
                        }
                        VStack(alignment: .leading, spacing: 2) {
                            Text(Days.long(film.date)).font(.caption).foregroundStyle(.white.opacity(0.7))
                            Text(film.title).font(.title3.bold()).lineLimit(2).minimumScaleFactor(0.8)
                            Spacer(minLength: 0)
                            if left > 1 {
                                HStack(alignment: .firstTextBaseline, spacing: 6) {
                                    Text("\(left)").font(.system(size: 48, weight: .heavy))
                                    Text("days").font(.subheadline.weight(.semibold))
                                }
                            } else {
                                Text(left == 1 ? "Tomorrow" : "Today").font(.title2.bold()).foregroundStyle(Color(red: 1, green: 0.35, blue: 0.43))
                            }
                        }
                        .padding(16)
                        .frame(maxWidth: .infinity, maxHeight: .infinity, alignment: .topLeading)
                    }
                    .foregroundStyle(.white)
                }
            } else {
                Text("Open ABFlicks to add your first film.").font(.subheadline).foregroundStyle(.white).padding(16)
            }
        }
        .containerBackground(Color(red: 0.07, green: 0.07, blue: 0.09), for: .widget)
        .widgetURL(entry.film.flatMap { Place.open($0.link) })
    }
}

@main
struct ABFlicksWidget: Widget {
    var body: some WidgetConfiguration {
        StaticConfiguration(kind: "Countdown", provider: Provider()) { CountdownView(entry: $0) }
            .configurationDisplayName("Next film")
            .description("Counts down to the next film in My List.")
            .supportedFamilies([.systemSmall, .systemMedium, .accessoryRectangular, .accessoryInline])
            .contentMarginsDisabled()
    }
}
