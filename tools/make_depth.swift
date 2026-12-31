// Makes a depth picture for each big homepage film picture, using Apple's own Vision tools on a Mac.
// Light is near, dark is far. Run:  swiftc tools/make_depth.swift -o /tmp/make_depth && /tmp/make_depth website/plugins/abflicks-home/assets/img
import AppKit
import CoreImage.CIFilterBuiltins
import Vision

let folder = URL(fileURLWithPath: CommandLine.arguments[1]), ci = CIContext(options: [.workingColorSpace: NSNull()])
let files = try FileManager.default.contentsOfDirectory(at: folder, includingPropertiesForKeys: nil).filter { $0.lastPathComponent.hasPrefix("hero-") && $0.pathExtension == "webp" }
for file in files.sorted(by: { $0.path < $1.path }) {
    guard let picture = NSImage(contentsOf: file)?.cgImage(forProposedRect: nil, context: nil, hints: nil) else { print("cannot read", file.lastPathComponent); continue }
    let handler = VNImageRequestHandler(cgImage: picture), find = VNGenerateForegroundInstanceMaskRequest()
    try handler.perform([find])
    guard let found = find.results?.first, !found.allInstances.isEmpty else { print("nothing in front:", file.lastPathComponent); continue }
    let mask = CIImage(cvPixelBuffer: try found.generateScaledMaskForImage(forInstances: found.allInstances, from: handler))
    let all = mask.extent, long = max(all.width, all.height)
    func soft(_ share: CGFloat) -> CIImage { mask.clampedToExtent().applyingGaussianBlur(sigma: long * share).cropped(to: all) }
    // Wide blurs make the middle of a figure nearer than its edges, so it looks round and not like cut paper.
    let near = [(soft(0.006), 0.45), (soft(0.03), 0.3), (soft(0.08), 0.25)].map { image, part in
        image.applyingFilter("CIColorMatrix", parameters: ["inputRVector": CIVector(x: part, y: 0, z: 0, w: 0), "inputGVector": CIVector(x: part, y: 0, z: 0, w: 0), "inputBVector": CIVector(x: part, y: 0, z: 0, w: 0), "inputAVector": CIVector(x: 0, y: 0, z: 0, w: 0), "inputBiasVector": CIVector(x: 0, y: 0, z: 0, w: 1)]).cropped(to: all)
    }
    let sum = near.dropFirst().reduce(near[0]) { $1.applyingFilter("CIAdditionCompositing", parameters: ["inputBackgroundImage": $0]) }
    let small = sum.transformed(by: .init(scaleX: 320 / long, y: 320 / long)), box = small.extent.integral
    let out = folder.appendingPathComponent(file.deletingPathExtension().lastPathComponent.replacingOccurrences(of: "hero-", with: "depth-") + ".jpg")
    guard let done = ci.createCGImage(small, from: box) else { print("cannot draw", out.lastPathComponent); continue }
    try NSBitmapImageRep(cgImage: done).representation(using: .jpeg, properties: [.compressionFactor: 0.7])!.write(to: out)
    print(out.lastPathComponent, done.width, done.height, found.allInstances.count, "figures", try Data(contentsOf: out).count, "bytes")
}
