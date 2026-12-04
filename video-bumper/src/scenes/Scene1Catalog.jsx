import {
  AbsoluteFill,
  useCurrentFrame,
  useVideoConfig,
  interpolate,
  spring,
} from "remotion";
import { C, FONT, shadow } from "../theme";

/*
 * SCENE 1: Katalog Multi-Lapak — 300 frames (10s)
 * Staggered product cards, relaxed tempo
 */

const products = [
  { name: "Vas Ukir Majapahit", sanggar: "Sanggar Melati", price: "Rp 285.000", badge: "ready", dim: "25×25×40 cm", weight: "3.2 kg", color1: "#D4826A", color2: "#B85032" },
  { name: "Guci Klasik Jumbo", sanggar: "Lapak Pak Budi", price: "Rp 450.000", badge: "po", poEst: "7–10 hari", dim: "35×35×60 cm", weight: "6.8 kg", color1: "#C4956A", color2: "#963D24" },
  { name: "Pot Taman Etnik", sanggar: "Sanggar Tanah Merah", price: "Rp 175.000", badge: "ready", dim: "30×30×35 cm", weight: "4.1 kg", color1: "#B8926A", color2: "#8B5E3C" },
  { name: "Celengan Tradisional", sanggar: "Sanggar Melati", price: "Rp 85.000", badge: "ready", dim: "15×12×18 cm", weight: "0.8 kg", color1: "#D49882", color2: "#B85032" },
  { name: "Kendi Air Jawa", sanggar: "Lapak Pak Budi", price: "Rp 220.000", badge: "po", poEst: "5–7 hari", dim: "20×20×30 cm", weight: "2.5 kg", color1: "#C8785A", color2: "#963D24" },
  { name: "Anglo Tanah Liat", sanggar: "Sanggar Tanah Merah", price: "Rp 150.000", badge: "ready", dim: "28×28×22 cm", weight: "3.5 kg", color1: "#A67C5B", color2: "#7A4F2F" },
];

const ProductCard = ({ product, frame, fps, delay, index }) => {
  const relFrame = Math.max(0, frame - delay);
  const popScale = spring({ frame: relFrame, fps, config: { damping: 12, stiffness: 80, mass: 1 } });
  const opacity = interpolate(relFrame, [0, 15], [0, 1], { extrapolateRight: "clamp" });
  const floatY = Math.sin((frame + index * 25) / 25) * 5;

  // Slower exit
  const exitOp = interpolate(frame, [255, 290], [1, 0], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });

  return (
    <div
      style={{
        opacity: opacity * exitOp,
        transform: `scale(${interpolate(popScale, [0, 1], [0.3, 1])}) translateY(${floatY}px)`,
        width: 310,
        borderRadius: 16,
        background: C.surface,
        border: `1.5px solid ${C.border}`,
        boxShadow: shadow(0.06),
        overflow: "hidden",
      }}
    >
      <div
        style={{
          height: 160,
          background: `linear-gradient(135deg, ${product.color1}40, ${product.color2}30)`,
          position: "relative",
          display: "flex",
          alignItems: "center",
          justifyContent: "center",
        }}
      >
        <svg width="80" height="100" viewBox="0 0 80 100" fill="none">
          <path
            d={
              index % 3 === 0
                ? "M25 20 C25 20 18 20 18 28 L15 70 C15 78 22 85 40 85 C58 85 65 78 65 70 L62 28 C62 20 55 20 55 20 Z"
                : index % 3 === 1
                  ? "M15 40 Q15 80 40 85 Q65 80 65 40 L60 30 Q40 25 20 30 Z"
                  : "M20 25 L18 65 C18 75 28 82 40 82 C52 82 62 75 62 65 L60 25 C60 20 50 18 40 18 C30 18 20 20 20 25 Z"
            }
            fill={product.color2}
            opacity={0.3}
          />
          <ellipse cx="40" cy={index % 3 === 0 ? "20" : "25"} rx="16" ry="5" fill={product.color1} opacity={0.3} />
        </svg>

        <div
          style={{
            position: "absolute",
            top: 10,
            right: 10,
            padding: "4px 12px",
            borderRadius: 20,
            fontSize: 12,
            fontWeight: 700,
            fontFamily: FONT,
            background: product.badge === "ready" ? C.greenBg : C.amberBg,
            color: product.badge === "ready" ? C.green : C.amber,
            border: `1px solid ${product.badge === "ready" ? C.green + "30" : C.amber + "30"}`,
          }}
        >
          {product.badge === "ready" ? "✓ Ready Stock" : `⏳ PO ${product.poEst}`}
        </div>

        <div
          style={{
            position: "absolute",
            bottom: 10,
            left: 10,
            padding: "3px 10px",
            borderRadius: 8,
            fontSize: 11,
            fontWeight: 600,
            fontFamily: FONT,
            background: C.surface + "E0",
            color: C.textSec,
          }}
        >
          {product.sanggar}
        </div>
      </div>

      <div style={{ padding: "14px 16px" }}>
        <div style={{ fontSize: 16, fontWeight: 700, color: C.text, fontFamily: FONT, marginBottom: 4 }}>
          {product.name}
        </div>
        <div style={{ fontSize: 18, fontWeight: 800, color: C.primary, fontFamily: FONT, marginBottom: 8 }}>
          {product.price}
        </div>
        <div style={{ display: "flex", gap: 12, fontSize: 11, color: C.textLight, fontFamily: FONT }}>
          <span>📐 {product.dim}</span>
          <span>⚖️ {product.weight}</span>
        </div>
      </div>
    </div>
  );
};

export const Scene1Catalog = () => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();

  const titleOp = interpolate(frame, [0, 25], [0, 1], { extrapolateRight: "clamp" });
  const titleX = interpolate(frame, [0, 25], [-50, 0], { extrapolateRight: "clamp" });

  return (
    <AbsoluteFill style={{ backgroundColor: C.bg, fontFamily: FONT, overflow: "hidden", padding: "0 60px" }}>
      <div style={{ position: "absolute", right: -100, top: -100, width: 400, height: 400, borderRadius: "50%", border: `2px solid ${C.border}`, opacity: 0.3 }} />
      <div style={{ position: "absolute", left: -80, bottom: -80, width: 300, height: 300, borderRadius: "50%", border: `2px solid ${C.primary}20`, opacity: 0.3 }} />

      <div style={{ position: "absolute", top: 50, left: 80, opacity: titleOp, transform: `translateX(${titleX}px)` }}>
        <div style={{ display: "flex", alignItems: "center", gap: 14, marginBottom: 8 }}>
          <div style={{ width: 40, height: 4, borderRadius: 2, background: C.primary }} />
          <span style={{ fontSize: 16, fontWeight: 600, color: C.primary, letterSpacing: 3, textTransform: "uppercase" }}>Scene 1</span>
        </div>
        <h2 style={{ fontSize: 44, fontWeight: 800, color: C.text, margin: 0, lineHeight: 1.1 }}>
          Katalog <span style={{ color: C.primary }}>Multi-Lapak</span>
        </h2>
        <p style={{ fontSize: 20, color: C.textSec, margin: "8px 0 0 0", fontWeight: 500 }}>
          Berbagai sanggar desa, satu marketplace
        </p>
      </div>

      {/* Slower stagger: 20-frame gaps */}
      <div style={{ position: "absolute", top: 200, left: 0, right: 0, display: "flex", justifyContent: "center", gap: 24, flexWrap: "wrap", padding: "0 60px" }}>
        {products.map((p, i) => (
          <ProductCard key={i} product={p} frame={frame} fps={fps} delay={30 + i * 20} index={i} />
        ))}
      </div>

      <div style={{ position: "absolute", top: 0, left: 0, width: "100%", height: 5, background: `linear-gradient(90deg, transparent, ${C.primary}, transparent)`, opacity: 0.6 }} />
      <div style={{ position: "absolute", bottom: 0, left: 0, width: "100%", height: 5, background: `linear-gradient(90deg, transparent, ${C.primary}, transparent)`, opacity: 0.6 }} />
    </AbsoluteFill>
  );
};
