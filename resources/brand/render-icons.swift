#!/usr/bin/env swift
import AppKit
import Foundation

/// Rasterizes the Rowdeck orange-R mark into NativePHP public/ icon files.
/// Uses resources/brand/logo-source.jpg (white corners become transparent)
/// clipped to a macOS-style squircle. Falls back to a vector draw of the
/// same horizontal-row R if the JPEG is missing.

let repoRoot = URL(fileURLWithPath: CommandLine.arguments[0])
    .standardizedFileURL
    .deletingLastPathComponent()
    .deletingLastPathComponent()
    .deletingLastPathComponent()

let publicDir = repoRoot.appendingPathComponent("public")
let brandDir = repoRoot.appendingPathComponent("resources/brand")
let sourceJpeg = brandDir.appendingPathComponent("logo-source.jpg")

struct RGBA {
    let r: CGFloat
    let g: CGFloat
    let b: CGFloat
    let a: CGFloat

    var cg: CGColor {
        NSColor(srgbRed: r, green: g, blue: b, alpha: a).cgColor
    }
}

let charcoalTop = RGBA(r: 51 / 255, g: 51 / 255, b: 53 / 255, a: 1)
let charcoalBottom = RGBA(r: 26 / 255, g: 26 / 255, b: 26 / 255, a: 1)
let orange = RGBA(r: 253 / 255, g: 63 / 255, b: 3 / 255, a: 1)
let amber = RGBA(r: 253 / 255, g: 160 / 255, b: 2 / 255, a: 1)

struct Bar {
    let y: CGFloat
    let h: CGFloat
    let x: CGFloat
    let w: CGFloat
    let stemX: CGFloat?
    let stemW: CGFloat?
}

/// 1024-canvas geometry traced from logo-source.jpg.
let bars: [Bar] = [
    Bar(y: 205, h: 31, x: 253, w: 406, stemX: nil, stemW: nil),
    Bar(y: 257, h: 30, x: 253, w: 464, stemX: nil, stemW: nil),
    Bar(y: 309, h: 30, x: 253, w: 486, stemX: nil, stemW: nil),
    Bar(y: 361, h: 30, x: 253, w: 489, stemX: nil, stemW: nil),
    Bar(y: 411, h: 31, x: 253, w: 477, stemX: nil, stemW: nil),
    Bar(y: 463, h: 32, x: 253, w: 440, stemX: nil, stemW: nil),
    Bar(y: 518, h: 28, x: 253, w: 205, stemX: 485, stemW: 156),
    Bar(y: 567, h: 27, x: 254, w: 241, stemX: 521, stemW: 157),
    Bar(y: 615, h: 27, x: 254, w: 274, stemX: 555, stemW: 159),
    Bar(y: 663, h: 26, x: 253, w: 309, stemX: 589, stemW: 159),
    Bar(y: 710, h: 27, x: 254, w: 343, stemX: 623, stemW: 162),
    Bar(y: 758, h: 27, x: 255, w: 251, stemX: 658, stemW: 158),
]

func roundedRect(_ rect: CGRect, radius: CGFloat) -> CGPath {
    CGPath(
        roundedRect: rect,
        cornerWidth: min(radius, rect.width / 2),
        cornerHeight: min(radius, rect.height / 2),
        transform: nil
    )
}

func squirclePath(in rect: CGRect) -> CGPath {
    roundedRect(rect, radius: rect.width * 0.2237)
}

func loadSourceImage() -> CGImage? {
    guard FileManager.default.fileExists(atPath: sourceJpeg.path),
          let nsImage = NSImage(contentsOf: sourceJpeg),
          let cg = nsImage.cgImage(forProposedRect: nil, context: nil, hints: nil)
    else {
        return nil
    }
    return cg
}

func punchWhite(in ctx: CGContext, width: Int, height: Int, opaque: Bool) {
    guard let data = ctx.data else { return }
    let bytesPerRow = ctx.bytesPerRow
    let ptr = data.bindMemory(to: UInt8.self, capacity: bytesPerRow * height)
    for y in 0..<height {
        for x in 0..<width {
            let i = y * bytesPerRow + x * 4
            let r = ptr[i]
            let g = ptr[i + 1]
            let b = ptr[i + 2]
            let maxc = max(r, max(g, b))
            let minc = min(r, min(g, b))
            let chroma = Int(maxc) - Int(minc)
            let isNeutral = chroma < 20
            let isFringe = isNeutral && minc > 70
            if isFringe {
                if opaque {
                    ptr[i] = 26
                    ptr[i + 1] = 26
                    ptr[i + 2] = 26
                    ptr[i + 3] = 255
                } else {
                    ptr[i] = 0
                    ptr[i + 1] = 0
                    ptr[i + 2] = 0
                    ptr[i + 3] = 0
                }
            }
        }
    }
}

func drawVectorMark(in ctx: CGContext, canvas: CGFloat) {
    ctx.setAllowsAntialiasing(true)
    ctx.setShouldAntialias(true)

    let scale = canvas / 1024
    let tile = CGRect(x: 0, y: 0, width: canvas, height: canvas)
    let corner = canvas * 0.2237

    ctx.saveGState()
    ctx.addPath(roundedRect(tile, radius: corner))
    ctx.clip()

    let tileGradient = CGGradient(
        colorsSpace: CGColorSpaceCreateDeviceRGB(),
        colors: [charcoalTop.cg, charcoalBottom.cg] as CFArray,
        locations: [0, 1]
    )!
    ctx.drawLinearGradient(
        tileGradient,
        start: CGPoint(x: canvas / 2, y: 0),
        end: CGPoint(x: canvas / 2, y: canvas),
        options: []
    )

    let rGradient = CGGradient(
        colorsSpace: CGColorSpaceCreateDeviceRGB(),
        colors: [orange.cg, amber.cg] as CFArray,
        locations: [0, 1]
    )!

    ctx.saveGState()
    for bar in bars {
        let path = CGMutablePath()
        path.addPath(roundedRect(
            CGRect(x: bar.x * scale, y: bar.y * scale, width: bar.w * scale, height: bar.h * scale),
            radius: bar.h * scale / 2
        ))
        if let stemX = bar.stemX, let stemW = bar.stemW {
            path.addPath(roundedRect(
                CGRect(x: stemX * scale, y: bar.y * scale, width: stemW * scale, height: bar.h * scale),
                radius: bar.h * scale / 2
            ))
        }
        ctx.addPath(path)
    }
    ctx.clip()
    ctx.drawLinearGradient(
        rGradient,
        start: CGPoint(x: 253 * scale, y: 205 * scale),
        end: CGPoint(x: 816 * scale, y: 784 * scale),
        options: []
    )
    ctx.restoreGState()
    ctx.restoreGState()
}

func renderPng(size: Int, to url: URL, opaque: Bool) {
    let pixels = size
    let colorSpace = CGColorSpaceCreateDeviceRGB()
    guard let ctx = CGContext(
        data: nil,
        width: pixels,
        height: pixels,
        bitsPerComponent: 8,
        bytesPerRow: 0,
        space: colorSpace,
        bitmapInfo: CGImageAlphaInfo.premultipliedLast.rawValue
    ) else {
        fputs("Failed to create context for \(size)px\n", stderr)
        exit(1)
    }

    ctx.clear(CGRect(x: 0, y: 0, width: pixels, height: pixels))

    let canvas = CGFloat(pixels)
    let tile = CGRect(x: 0, y: 0, width: canvas, height: canvas)
    ctx.saveGState()
    ctx.addPath(squirclePath(in: tile))
    ctx.clip()

    if opaque {
        ctx.setFillColor(charcoalBottom.cg)
        ctx.fill(tile)
    }

    if let source = loadSourceImage() {
        ctx.interpolationQuality = .high
        ctx.draw(source, in: tile)
    } else {
        ctx.translateBy(x: 0, y: canvas)
        ctx.scaleBy(x: 1, y: -1)
        drawVectorMark(in: ctx, canvas: canvas)
    }
    ctx.restoreGState()

    punchWhite(in: ctx, width: pixels, height: pixels, opaque: opaque)

    guard let image = ctx.makeImage() else {
        fputs("Failed to make image for \(size)px\n", stderr)
        exit(1)
    }

    let dest = CGImageDestinationCreateWithURL(url as CFURL, "public.png" as CFString, 1, nil)!
    CGImageDestinationAddImage(dest, image, nil)
    if !CGImageDestinationFinalize(dest) {
        fputs("Failed to write \(url.path)\n", stderr)
        exit(1)
    }
}

func run(_ launchPath: String, _ arguments: [String]) {
    let process = Process()
    process.executableURL = URL(fileURLWithPath: launchPath)
    process.arguments = arguments
    try! process.run()
    process.waitUntilExit()
    if process.terminationStatus != 0 {
        fputs("Command failed: \(launchPath) \(arguments.joined(separator: " "))\n", stderr)
        exit(Int32(process.terminationStatus))
    }
}

try FileManager.default.createDirectory(at: publicDir, withIntermediateDirectories: true)

let iconPng = publicDir.appendingPathComponent("icon.png")
renderPng(size: 1024, to: iconPng, opaque: false)

let appleTouch = publicDir.appendingPathComponent("apple-touch-icon.png")
renderPng(size: 180, to: appleTouch, opaque: true)

let iconset = brandDir.appendingPathComponent("Rowdeck.iconset")
try? FileManager.default.removeItem(at: iconset)
try FileManager.default.createDirectory(at: iconset, withIntermediateDirectories: true)

let iconsetSizes: [(String, Int)] = [
    ("icon_16x16.png", 16),
    ("icon_16x16@2x.png", 32),
    ("icon_32x32.png", 32),
    ("icon_32x32@2x.png", 64),
    ("icon_128x128.png", 128),
    ("icon_128x128@2x.png", 256),
    ("icon_256x256.png", 256),
    ("icon_256x256@2x.png", 512),
    ("icon_512x512.png", 512),
    ("icon_512x512@2x.png", 1024),
]

for (name, size) in iconsetSizes {
    renderPng(size: size, to: iconset.appendingPathComponent(name), opaque: false)
}

let icns = publicDir.appendingPathComponent("icon.icns")
run("/usr/bin/iconutil", ["-c", "icns", "-o", icns.path, iconset.path])

let icoPngs = [16, 32, 48, 256].map { size -> String in
    let url = brandDir.appendingPathComponent("ico-\(size).png")
    renderPng(size: size, to: url, opaque: false)
    return url.path
}

let packer = brandDir.appendingPathComponent("pngs-to-ico.py")
run("/usr/bin/python3", [packer.path, publicDir.appendingPathComponent("icon.ico").path] + icoPngs)
run("/usr/bin/python3", [packer.path, publicDir.appendingPathComponent("favicon.ico").path] + Array(icoPngs.prefix(3)))

try FileManager.default.removeItem(at: iconset)
for path in icoPngs {
    try? FileManager.default.removeItem(atPath: path)
}

print("Wrote Rowdeck orange-R icons in \(publicDir.path)")
