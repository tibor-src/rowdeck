#!/usr/bin/env swift
import AppKit
import Foundation

/// Rasterizes the Rowdeck mark into NativePHP public/ icon files.
/// Three table rows on a dark squircle; the middle row is selected.

let repoRoot = URL(fileURLWithPath: CommandLine.arguments[0])
    .standardizedFileURL
    .deletingLastPathComponent()
    .deletingLastPathComponent()
    .deletingLastPathComponent()

let publicDir = repoRoot.appendingPathComponent("public")
let brandDir = repoRoot.appendingPathComponent("resources/brand")

struct RGBA {
    let r: CGFloat
    let g: CGFloat
    let b: CGFloat
    let a: CGFloat

    var color: NSColor {
        NSColor(srgbRed: r, green: g, blue: b, alpha: a)
    }

    var cg: CGColor {
        color.cgColor
    }
}

let zinc950 = RGBA(r: 9 / 255, g: 9 / 255, b: 11 / 255, a: 1)
let zinc900 = RGBA(r: 24 / 255, g: 24 / 255, b: 27 / 255, a: 1)
let zinc800 = RGBA(r: 39 / 255, g: 39 / 255, b: 42 / 255, a: 1)
let zinc500 = RGBA(r: 113 / 255, g: 113 / 255, b: 122 / 255, a: 1)
let sky500 = RGBA(r: 14 / 255, g: 165 / 255, b: 233 / 255, a: 1)
let sky400 = RGBA(r: 56 / 255, g: 189 / 255, b: 248 / 255, a: 1)

func roundedRect(_ rect: CGRect, radius: CGFloat) -> CGPath {
    CGPath(
        roundedRect: rect,
        cornerWidth: min(radius, rect.width / 2),
        cornerHeight: min(radius, rect.height / 2),
        transform: nil
    )
}

func drawMark(in ctx: CGContext, canvas: CGFloat) {
    ctx.setAllowsAntialiasing(true)
    ctx.setShouldAntialias(true)

    let useShadow = canvas >= 64
    let insetRatio: CGFloat = canvas >= 256 ? 0.07 : (canvas >= 64 ? 0.05 : 0.03)
    let inset = canvas * insetRatio
    let tile = CGRect(x: inset, y: inset, width: canvas - inset * 2, height: canvas - inset * 2)
    let corner = tile.width * 0.2237

    if useShadow {
        ctx.saveGState()
        ctx.setShadow(
            offset: CGSize(width: 0, height: canvas * 0.018),
            blur: canvas * 0.035,
            color: NSColor.black.withAlphaComponent(0.42).cgColor
        )
        ctx.setFillColor(zinc900.cg)
        ctx.addPath(roundedRect(tile, radius: corner))
        ctx.fillPath()
        ctx.restoreGState()
    }

    ctx.saveGState()
    ctx.addPath(roundedRect(tile, radius: corner))
    ctx.clip()

    let gradient = CGGradient(
        colorsSpace: CGColorSpaceCreateDeviceRGB(),
        colors: [zinc900.cg, zinc950.cg] as CFArray,
        locations: [0, 1]
    )!
    ctx.drawLinearGradient(
        gradient,
        start: CGPoint(x: tile.midX, y: tile.minY),
        end: CGPoint(x: tile.midX, y: tile.maxY),
        options: []
    )

    ctx.setStrokeColor(NSColor.white.withAlphaComponent(canvas >= 64 ? 0.08 : 0.06).cgColor)
    ctx.setLineWidth(max(1, canvas * 0.008))
    let inner = tile.insetBy(dx: canvas * 0.006, dy: canvas * 0.006)
    ctx.addPath(roundedRect(inner, radius: corner * 0.92))
    ctx.strokePath()

    let barHeight = max(2.5, tile.height * (canvas >= 28 ? 0.09 : 0.12))
    let gap = max(canvas >= 32 ? 2.0 : 1.5, tile.height * (canvas >= 28 ? 0.055 : 0.07))
    let stack = barHeight * 3 + gap * 2
    let rowWidth = tile.width * (canvas >= 28 ? 0.64 : 0.7)
    let rowX = tile.midX - rowWidth / 2
    var barY = tile.midY - stack / 2
    let barRadius = barHeight / 2
    let usePips = canvas >= 28
    let pip = barHeight
    let pipGap = max(canvas * 0.012, barHeight * 0.38)

    for index in 0..<3 {
        let selected = index == 1
        let pipRect = CGRect(x: rowX, y: barY, width: pip, height: barHeight)
        let valueRect = usePips
            ? CGRect(
                x: rowX + pip + pipGap,
                y: barY,
                width: rowWidth - pip - pipGap,
                height: barHeight
            )
            : CGRect(x: rowX, y: barY, width: rowWidth, height: barHeight)

        func fill(_ rect: CGRect) {
            ctx.addPath(roundedRect(rect, radius: barRadius))
            if selected, canvas >= 64 {
                let barGradient = CGGradient(
                    colorsSpace: CGColorSpaceCreateDeviceRGB(),
                    colors: [sky400.cg, sky500.cg] as CFArray,
                    locations: [0, 1]
                )!
                ctx.saveGState()
                ctx.addPath(roundedRect(rect, radius: barRadius))
                ctx.clip()
                ctx.drawLinearGradient(
                    barGradient,
                    start: CGPoint(x: rect.minX, y: rect.midY),
                    end: CGPoint(x: rect.maxX, y: rect.midY),
                    options: []
                )
                ctx.restoreGState()
            } else {
                ctx.setFillColor(selected ? sky500.cg : zinc500.cg)
                ctx.fillPath()
            }
        }

        if usePips {
            fill(pipRect)
        }
        fill(valueRect)
        barY += barHeight + gap
    }

    ctx.restoreGState()

    ctx.setStrokeColor(zinc800.cg)
    ctx.setLineWidth(max(1, canvas * 0.006))
    ctx.addPath(roundedRect(tile, radius: corner))
    ctx.strokePath()
}

func renderPng(size: Int, to url: URL) {
    let scale: CGFloat = 1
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

    ctx.translateBy(x: 0, y: CGFloat(pixels))
    ctx.scaleBy(x: scale, y: -scale)
    ctx.clear(CGRect(x: 0, y: 0, width: pixels, height: pixels))
    drawMark(in: ctx, canvas: CGFloat(pixels))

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
renderPng(size: 1024, to: iconPng)

let appleTouch = publicDir.appendingPathComponent("apple-touch-icon.png")
renderPng(size: 180, to: appleTouch)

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
    renderPng(size: size, to: iconset.appendingPathComponent(name))
}

let icns = publicDir.appendingPathComponent("icon.icns")
run("/usr/bin/iconutil", ["-c", "icns", "-o", icns.path, iconset.path])

let icoPngs = [16, 32, 48, 256].map { size -> String in
    let url = brandDir.appendingPathComponent("ico-\(size).png")
    renderPng(size: size, to: url)
    return url.path
}

let packer = brandDir.appendingPathComponent("pngs-to-ico.py")
run("/usr/bin/python3", [packer.path, publicDir.appendingPathComponent("icon.ico").path] + icoPngs)
run("/usr/bin/python3", [packer.path, publicDir.appendingPathComponent("favicon.ico").path] + Array(icoPngs.prefix(3)))

try FileManager.default.removeItem(at: iconset)
for path in icoPngs {
    try? FileManager.default.removeItem(atPath: path)
}

print("Wrote Rowdeck icons in \(publicDir.path)")
