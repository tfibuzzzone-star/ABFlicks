import SwiftUI
import UIKit

/// Posters of saved films stay on the phone, so My List and the widget work without internet.
enum Posters {
    static func keep(_ addresses: [String]) async {
        let folder = Place.folder.appending(path: "posters")
        try? FileManager.default.createDirectory(at: folder, withIntermediateDirectories: true)
        let wanted = Set(addresses.filter { !$0.isEmpty }.map { Place.poster($0).lastPathComponent })
        for old in (try? FileManager.default.contentsOfDirectory(at: folder, includingPropertiesForKeys: nil)) ?? [] where !wanted.contains(old.lastPathComponent) {
            try? FileManager.default.removeItem(at: old)
        }
        for address in addresses {
            if Task.isCancelled { return }
            let file = Place.poster(address)
            guard !address.isEmpty, !FileManager.default.fileExists(atPath: file.path()), let image = await PictureStore.shared.image(address) else { continue }
            // Small enough for the widget, which has little memory.
            let size = CGSize(width: 400, height: 400 * image.size.height / max(image.size.width, 1))
            let small = await image.byPreparingThumbnail(ofSize: size) ?? image
            try? small.jpegData(compressionQuality: 0.85)?.write(to: file, options: .atomic)
        }
    }
}

actor PictureStore {
    static let shared = PictureStore()
    private let ready = NSCache<NSString, UIImage>()
    private var loading = [String: Task<UIImage?, Never>]()
    private let session: URLSession = {
        let c = URLSessionConfiguration.default
        c.urlCache = URLCache(memoryCapacity: 20_000_000, diskCapacity: 200_000_000)
        c.requestCachePolicy = .returnCacheDataElseLoad
        return URLSession(configuration: c)
    }()

    init() { ready.countLimit = 150 }

    func image(_ address: String) async -> UIImage? {
        if let done = ready.object(forKey: address as NSString) { return done }
        if let task = loading[address] { return await task.value }
        let session = session
        let task = Task<UIImage?, Never> {
            if let data = try? Data(contentsOf: Place.poster(address)), let kept = UIImage(data: data) { return await kept.byPreparingForDisplay() ?? kept }
            guard let url = URL(string: address), url.scheme == "https", let (data, answer) = try? await session.data(from: url),
                  (answer as? HTTPURLResponse)?.statusCode == 200, let image = UIImage(data: data) else { return nil }
            return await image.byPreparingForDisplay() ?? image
        }
        loading[address] = task
        let image = await task.value
        loading[address] = nil
        if let image { ready.setObject(image, forKey: address as NSString) }
        return image
    }
}

/// A picture that fills its frame. Until it arrives, or if it never does, the film's name stands in.
struct Picture: View {
    let address: String
    var name = ""
    var focus = Alignment.center
    @State private var image: UIImage?

    var body: some View {
        Color.raised
            .overlay {
                if image == nil, !name.isEmpty {
                    Text(name).font(.footnote.weight(.semibold)).foregroundStyle(.secondary).multilineTextAlignment(.center).padding(8)
                }
            }
            .overlay(alignment: focus) {
                if let image {
                    Image(uiImage: image).resizable().scaledToFill().transition(.opacity)
                }
            }
            .clipped()
            .accessibilityHidden(true)
            .task(id: address) {
                // The old picture stays until the new one is here, so a film page never flashes an empty poster.
                guard !address.isEmpty else {
                    image = nil
                    return
                }
                let loaded = await PictureStore.shared.image(address)
                if !Task.isCancelled { withAnimation(.easeOut(duration: 0.2)) { image = loaded } }
            }
    }
}
