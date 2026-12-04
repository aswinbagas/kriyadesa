import {
  AbsoluteFill,
  useCurrentFrame,
  useVideoConfig,
  interpolate,
  spring,
} from "remotion";
import { C, FONT, shadow } from "../theme";

/*
 * SCENE 2: Keranjang & Packing Kayu — 300 frames (10s)
 */

const cartItems = [
  { name: "Vas Ukir Majapahit", sanggar: "Sanggar Melati", price: "Rp 285.000", qty: 1, weight: 3.2 },
  { name: "Guci Klasik Jumbo", sanggar: "Lapak Pak Budi", price: "Rp 450.000", qty: 1, weight: 6.8 },
  { name: "Pot Taman Etnik", sanggar: "Sanggar Tanah Merah", price: "Rp 175.000", qty: 2, weight: 4.1 },
];

const CartItem = ({ item, frame, delay, index }) => {
  const relFrame = Math.max(0, frame - delay);
  const slideX = interpolate(relFrame, [0, 20], [-300, 0], {
    extrapolateRight: "clamp",
    easing: (t) => 1 - Math.pow(1 - t, 3),
  });
  const opacity = interpolate(relFrame, [0, 18], [0, 1], { extrapolateRight: "clamp" });

  const groupFrame = Math.max(0, frame - 140);
  const groupX = interpolate(groupFrame, [0, 20], [0, index === 1 ? 0 : index === 0 ? 20 : -20], { extrapolateRight: "clamp" });

  return (
    <div
      style={{
        opacity,
        transform: `translateX(${slideX + groupX}px)`,
        display: "flex",
        alignItems: "center",
        gap: 16,
        padding: "14px 20px",
        background: C.surface,
        borderRadius: 14,
        border: `1.5px solid ${C.border}`,
        boxShadow: shadow(0.04),
        marginBottom: 10,
      }}
    >
      <div
        style={{
          width: 56,
          height: 56,
          borderRadius: 12,
          background: `linear-gradient(135deg, ${C.primary}25, ${C.primaryDark}15)`,
          display: "flex",
          alignItems: "center",
          justifyContent: "center",
          flexShrink: 0,
        }}
      >
        <svg width="32" height="36" viewBox="0 0 32 36" fill="none">
          <path d="M8 8 C8 8 5 8 5 12 L4 28 C4 31 7 34 16 34 C25 34 28 31 28 28 L27 12 C27 8 24 8 24 8 Z" fill={C.primary} opacity={0.4} />
        </svg>
      </div>
      <div style={{ flex: 1 }}>
        <div style={{ fontSize: 15, fontWeight: 700, color: C.text, fontFamily: FONT }}>{item.name}</div>
        <div style={{ fontSize: 12, color: C.textSec, fontFamily: FONT, marginTop: 2 }}>{item.sanggar} · {item.weight} kg</div>
      </div>
      <div style={{ textAlign: "right" }}>
        <div style={{ fontSize: 15, fontWeight: 700, color: C.primary, fontFamily: FONT }}>{item.price}</div>
        <div style={{ fontSize: 12, color: C.textSec, fontFamily: FONT }}>×{item.qty}</div>
      </div>
    </div>
  );
};

const WoodenCrate = ({ frame, fps }) => {
  const enterFrame = Math.max(0, frame - 110);
  const scale = spring({ frame: enterFrame, fps, config: { damping: 14, stiffness: 60 } });
  const opacity = interpolate(enterFrame, [0, 18], [0, 1], { extrapolateRight: "clamp" });

  // Slower fill
  const fillProgress = interpolate(frame, [140, 210], [0, 1], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });
  const totalWeight = interpolate(frame, [150, 220], [0, 18.2], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });
  const volWeight = interpolate(frame, [160, 230], [0, 22.5], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });

  return (
    <div style={{ opacity, transform: `scale(${interpolate(scale, [0, 1], [0.5, 1])})`, display: "flex", flexDirection: "column", alignItems: "center", gap: 20 }}>
      <div style={{ position: "relative", width: 280, height: 220 }}>
        <svg width="280" height="220" viewBox="0 0 280 220" fill="none">
          <rect x="20" y="40" width="240" height="160" rx="8" fill="#D4A76A" opacity={0.3} />
          <rect x="20" y="40" width="240" height="160" rx="8" stroke="#B8905A" strokeWidth="3" fill="none" />
          {[70, 100, 130, 160].map((y) => (
            <line key={y} x1="25" y1={y} x2="255" y2={y} stroke="#C4986A" strokeWidth="1" opacity="0.4" />
          ))}
          {[80, 140, 200].map((x) => (
            <line key={x} x1={x} y1="45" x2={x} y2="195" stroke="#C4986A" strokeWidth="1.5" opacity="0.3" />
          ))}
          {[[20,40,50,40,20,70],[260,40,230,40,260,70],[20,200,50,200,20,170],[260,200,230,200,260,170]].map((pts, i) => (
            <polyline key={i} points={`${pts[0]},${pts[1]} ${pts[2]},${pts[3]} ${pts[2]},${pts[3]} ${pts[4]},${pts[5]}`} stroke="#A07840" strokeWidth="4" fill="none" opacity="0.5" />
          ))}
          <rect x="30" y={195 - fillProgress * 145} width="220" height={fillProgress * 145} rx="4" fill={C.primary} opacity={0.15} />
          <text x="140" y="125" textAnchor="middle" fontFamily={FONT} fontSize="16" fontWeight="700" fill={C.primary} opacity={fillProgress > 0.3 ? 0.6 : 0}>
            {Math.round(fillProgress * 100)}% Kapasitas
          </text>
        </svg>

        {/* Items flying into crate — slower */}
        {[0, 1, 2].map((i) => {
          const flyFrame = Math.max(0, frame - 150 - i * 18);
          const flyProgress = interpolate(flyFrame, [0, 25], [0, 1], { extrapolateRight: "clamp" });
          const startX = -120 - i * 40;
          const startY = -60 + i * 30;
          return (
            <div
              key={i}
              style={{
                position: "absolute",
                left: interpolate(flyProgress, [0, 1], [startX, 100 + i * 30]),
                top: interpolate(flyProgress, [0, 1], [startY, 100]),
                width: 36,
                height: 36,
                borderRadius: 8,
                background: `linear-gradient(135deg, ${C.primary}40, ${C.primaryDark}30)`,
                opacity: flyProgress > 0 && flyProgress < 0.95 ? 0.8 : 0,
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
                fontSize: 18,
                transform: `rotate(${flyProgress * 360}deg) scale(${1 - flyProgress * 0.3})`,
              }}
            >
              🏺
            </div>
          );
        })}
      </div>

      <div
        style={{
          display: "flex",
          gap: 24,
          opacity: interpolate(frame, [170, 200], [0, 1], { extrapolateLeft: "clamp", extrapolateRight: "clamp" }),
        }}
      >
        <div style={{ padding: "10px 20px", borderRadius: 12, background: C.amberBg, border: `1px solid ${C.amber}30` }}>
          <div style={{ fontSize: 11, color: C.amber, fontFamily: FONT, fontWeight: 600 }}>Berat Aktual</div>
          <div style={{ fontSize: 22, fontWeight: 800, color: C.amber, fontFamily: FONT }}>{totalWeight.toFixed(1)} kg</div>
        </div>
        <div style={{ padding: "10px 20px", borderRadius: 12, background: `${C.primary}10`, border: `1px solid ${C.primary}30` }}>
          <div style={{ fontSize: 11, color: C.primary, fontFamily: FONT, fontWeight: 600 }}>Berat Volumetrik</div>
          <div style={{ fontSize: 22, fontWeight: 800, color: C.primary, fontFamily: FONT }}>{volWeight.toFixed(1)} kg</div>
        </div>
      </div>
    </div>
  );
};

export const Scene2Cart = () => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();

  const titleOp = interpolate(frame, [0, 20], [0, 1], { extrapolateRight: "clamp" });
  const titleX = interpolate(frame, [0, 20], [-40, 0], { extrapolateRight: "clamp" });
  const exitOp = interpolate(frame, [265, 295], [1, 0], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });

  return (
    <AbsoluteFill style={{ backgroundColor: C.bg, fontFamily: FONT, overflow: "hidden", opacity: exitOp }}>
      <div style={{ position: "absolute", top: 45, left: 80, opacity: titleOp, transform: `translateX(${titleX}px)` }}>
        <div style={{ display: "flex", alignItems: "center", gap: 14, marginBottom: 8 }}>
          <div style={{ width: 40, height: 4, borderRadius: 2, background: C.primary }} />
          <span style={{ fontSize: 16, fontWeight: 600, color: C.primary, letterSpacing: 3, textTransform: "uppercase" }}>Scene 2</span>
        </div>
        <h2 style={{ fontSize: 44, fontWeight: 800, color: C.text, margin: 0, lineHeight: 1.1 }}>
          Keranjang & <span style={{ color: C.primary }}>Packing Kayu</span>
        </h2>
      </div>

      <div style={{ position: "absolute", top: 180, left: 0, right: 0, display: "flex", justifyContent: "center", gap: 60, padding: "0 80px" }}>
        <div style={{ width: 480 }}>
          <div style={{ fontSize: 18, fontWeight: 700, color: C.text, marginBottom: 16, opacity: titleOp, display: "flex", alignItems: "center", gap: 8 }}>
            🛒 Keranjang Belanja
            <span style={{ fontSize: 13, fontWeight: 600, color: C.surface, background: C.primary, borderRadius: 20, padding: "2px 10px" }}>3 item</span>
          </div>
          {cartItems.map((item, i) => (
            <CartItem key={i} item={item} frame={frame} delay={20 + i * 22} index={i} />
          ))}
          <div
            style={{
              opacity: interpolate(frame, [95, 120], [0, 1], { extrapolateLeft: "clamp", extrapolateRight: "clamp" }),
              marginTop: 12,
              padding: "14px 20px",
              background: `${C.primary}08`,
              borderRadius: 14,
              border: `1.5px solid ${C.primary}20`,
              display: "flex",
              justifyContent: "space-between",
              alignItems: "center",
            }}
          >
            <span style={{ fontSize: 16, fontWeight: 600, color: C.textSec }}>Total</span>
            <span style={{ fontSize: 24, fontWeight: 800, color: C.primary }}>Rp 1.085.000</span>
          </div>
        </div>

        <div style={{ width: 400, display: "flex", alignItems: "center", justifyContent: "center" }}>
          <WoodenCrate frame={frame} fps={fps} />
        </div>
      </div>

      <div style={{ position: "absolute", top: 420, left: "50%", transform: "translateX(-50%)", opacity: interpolate(frame, [135, 160], [0, 0.6], { extrapolateLeft: "clamp", extrapolateRight: "clamp" }) }}>
        <svg width="60" height="30" viewBox="0 0 60 30">
          <path d="M5 15 L45 15 M38 8 L48 15 L38 22" stroke={C.primary} strokeWidth="3" fill="none" strokeLinecap="round" />
        </svg>
      </div>

      <div style={{ position: "absolute", top: 0, left: 0, width: "100%", height: 5, background: `linear-gradient(90deg, transparent, ${C.primary}, transparent)`, opacity: 0.6 }} />
      <div style={{ position: "absolute", bottom: 0, left: 0, width: "100%", height: 5, background: `linear-gradient(90deg, transparent, ${C.primary}, transparent)`, opacity: 0.6 }} />
    </AbsoluteFill>
  );
};
