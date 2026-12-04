import {
  AbsoluteFill,
  useCurrentFrame,
  useVideoConfig,
  interpolate,
  spring,
} from "remotion";
import { C, FONT, shadow } from "../theme";

/*
 * SCENE 3: Direct QRIS & Split-Order — 300 frames (10s)
 */

const QRISCode = ({ frame, fps }) => {
  const enterFrame = Math.max(0, frame - 15);
  const scale = spring({ frame: enterFrame, fps, config: { damping: 14, stiffness: 60 } });
  const opacity = interpolate(enterFrame, [0, 18], [0, 1], { extrapolateRight: "clamp" });

  const rows = 11;
  const cellSize = 18;
  const gap = 2;
  const pattern = [
    [1,1,1,1,1,0,1,0,1,1,1],
    [1,0,0,0,1,0,0,1,1,0,1],
    [1,0,1,0,1,0,1,0,1,0,1],
    [1,0,0,0,1,0,0,1,0,0,1],
    [1,1,1,1,1,0,1,0,1,1,1],
    [0,0,0,0,0,0,1,1,0,0,0],
    [1,0,1,0,1,1,0,1,1,0,1],
    [0,1,0,1,0,0,1,0,0,1,0],
    [1,1,1,1,1,0,0,1,0,1,1],
    [1,0,0,0,1,0,1,0,1,0,0],
    [1,0,1,0,1,0,1,1,1,1,1],
  ];

  const scanY = interpolate(frame % 90, [0, 90], [0, rows * (cellSize + gap)]);

  // Payment at frame 160 (slower)
  const paid = frame > 160;
  const checkScale = spring({ frame: Math.max(0, frame - 160), fps, config: { damping: 10, stiffness: 80 } });

  return (
    <div style={{ opacity, transform: `scale(${interpolate(scale, [0, 1], [0.5, 1])})`, position: "relative" }}>
      <div
        style={{
          width: 300,
          height: 460,
          borderRadius: 30,
          background: C.surface,
          border: `3px solid ${C.border}`,
          boxShadow: shadow(0.1),
          overflow: "hidden",
          position: "relative",
        }}
      >
        <div style={{ height: 36, background: C.text, display: "flex", alignItems: "center", justifyContent: "center" }}>
          <div style={{ width: 60, height: 5, borderRadius: 3, background: C.textSec }} />
        </div>

        <div style={{ padding: "14px 20px", borderBottom: `1px solid ${C.border}`, display: "flex", alignItems: "center", gap: 10 }}>
          <div style={{ fontSize: 14, fontWeight: 700, color: C.text, fontFamily: FONT }}>Pembayaran QRIS</div>
          <div style={{ flex: 1 }} />
          <div style={{ fontSize: 12, color: C.textSec, fontFamily: FONT }}>⏱ {paid ? "Lunas" : "Menunggu..."}</div>
        </div>

        <div style={{ textAlign: "center", padding: "12px 0 8px" }}>
          <div style={{ fontSize: 12, color: C.textSec, fontFamily: FONT }}>Total Bayar</div>
          <div style={{ fontSize: 28, fontWeight: 800, color: C.text, fontFamily: FONT }}>Rp 1.085.000</div>
        </div>

        <div style={{ display: "flex", justifyContent: "center", padding: "10px 0", position: "relative" }}>
          <div style={{ position: "relative", padding: 12, background: C.surface, borderRadius: 12, border: `1px solid ${C.border}` }}>
            <div style={{ position: "relative", overflow: "hidden" }}>
              {pattern.map((row, ri) => (
                <div key={ri} style={{ display: "flex", gap }}>
                  {row.map((cell, ci) => {
                    const cellDelay = ri * 3 + ci * 0.8;
                    const cellOp = interpolate(frame, [25 + cellDelay, 35 + cellDelay], [0, 1], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });
                    return (
                      <div
                        key={ci}
                        style={{
                          width: cellSize,
                          height: cellSize,
                          marginBottom: gap,
                          borderRadius: 3,
                          background: cell ? C.text : "transparent",
                          opacity: cellOp * (paid ? 0.3 : 1),
                        }}
                      />
                    );
                  })}
                </div>
              ))}
              {!paid && (
                <div
                  style={{
                    position: "absolute",
                    top: scanY,
                    left: 0,
                    width: "100%",
                    height: 3,
                    background: `linear-gradient(90deg, transparent, ${C.primary}, transparent)`,
                    boxShadow: `0 0 10px ${C.primary}80`,
                  }}
                />
              )}
            </div>
            <div style={{ textAlign: "center", marginTop: 8, fontSize: 11, color: C.textLight, fontFamily: FONT, fontWeight: 600 }}>
              Powered by DUITKU
            </div>

            {paid && (
              <div
                style={{
                  position: "absolute",
                  top: 0,
                  left: 0,
                  right: 0,
                  bottom: 0,
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "center",
                  background: `${C.greenBg}D0`,
                  borderRadius: 12,
                  transform: `scale(${interpolate(checkScale, [0, 1], [0.3, 1])})`,
                  opacity: interpolate(checkScale, [0, 1], [0, 1]),
                }}
              >
                <div
                  style={{
                    width: 80,
                    height: 80,
                    borderRadius: "50%",
                    background: C.green,
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "center",
                  }}
                >
                  <svg width="44" height="44" viewBox="0 0 44 44" fill="none">
                    <path d="M12 22 L19 29 L32 16" stroke="white" strokeWidth="4" strokeLinecap="round" strokeLinejoin="round" />
                  </svg>
                </div>
              </div>
            )}
          </div>
        </div>

        {paid && (
          <div
            style={{
              textAlign: "center",
              padding: "6px 0",
              opacity: interpolate(frame, [170, 190], [0, 1], { extrapolateLeft: "clamp", extrapolateRight: "clamp" }),
            }}
          >
            <span style={{ fontSize: 18, fontWeight: 800, color: C.green, fontFamily: FONT, letterSpacing: 2 }}>
              ✓ PEMBAYARAN LUNAS
            </span>
          </div>
        )}
      </div>
    </div>
  );
};

const SplitOrder = ({ frame, fps }) => {
  const enterFrame = Math.max(0, frame - 180);
  const opacity = interpolate(enterFrame, [0, 20], [0, 1], { extrapolateRight: "clamp" });

  const orders = [
    { sanggar: "Sanggar Melati", item: "Vas Ukir Majapahit", amount: "Rp 285.000", id: "ORD-001" },
    { sanggar: "Lapak Pak Budi", item: "Guci Klasik Jumbo", amount: "Rp 450.000", id: "ORD-002" },
    { sanggar: "Sanggar Tanah Merah", item: "Pot Taman Etnik ×2", amount: "Rp 350.000", id: "ORD-003" },
  ];

  const splitProgress = interpolate(enterFrame, [15, 50], [0, 1], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });

  return (
    <div style={{ opacity, display: "flex", flexDirection: "column", alignItems: "center", gap: 18 }}>
      <div
        style={{
          opacity: interpolate(splitProgress, [0, 0.5], [1, 0]),
          transform: `scale(${1 - splitProgress * 0.3})`,
          padding: "14px 24px",
          background: C.surface,
          borderRadius: 14,
          border: `2px solid ${C.primary}40`,
          boxShadow: shadow(0.06),
          textAlign: "center",
          marginBottom: 8,
        }}
      >
        <div style={{ fontSize: 13, color: C.textSec, fontFamily: FONT }}>Tagihan Induk</div>
        <div style={{ fontSize: 22, fontWeight: 800, color: C.text, fontFamily: FONT }}>Rp 1.085.000</div>
        <div style={{ fontSize: 12, color: C.textLight, fontFamily: FONT, marginTop: 4 }}>→ Membelah ke 3 pesanan terpisah</div>
      </div>

      <div style={{ display: "flex", gap: 50, opacity: interpolate(splitProgress, [0.3, 0.6], [0, 1], { extrapolateLeft: "clamp", extrapolateRight: "clamp" }) }}>
        {["↙", "↓", "↘"].map((arrow, i) => (
          <span key={i} style={{ fontSize: 24, color: C.primary, fontWeight: 700 }}>{arrow}</span>
        ))}
      </div>

      <div style={{ display: "flex", gap: 16 }}>
        {orders.map((order, i) => {
          const cardDelay = 40 + i * 15;
          const cardFrame = Math.max(0, enterFrame - cardDelay);
          const cardScale = spring({ frame: cardFrame, fps, config: { damping: 12, stiffness: 80 } });
          const cardOp = interpolate(cardFrame, [0, 12], [0, 1], { extrapolateRight: "clamp" });

          return (
            <div
              key={i}
              style={{
                opacity: cardOp,
                transform: `scale(${interpolate(cardScale, [0, 1], [0.5, 1])})`,
                width: 200,
                padding: "14px 16px",
                background: C.surface,
                borderRadius: 14,
                border: `1.5px solid ${C.border}`,
                boxShadow: shadow(0.05),
              }}
            >
              <div style={{ fontSize: 10, fontWeight: 700, color: C.primary, fontFamily: FONT, marginBottom: 6, letterSpacing: 1 }}>{order.id}</div>
              <div style={{ fontSize: 12, fontWeight: 700, color: C.text, fontFamily: FONT }}>{order.sanggar}</div>
              <div style={{ fontSize: 11, color: C.textSec, fontFamily: FONT, marginTop: 2 }}>{order.item}</div>
              <div style={{ fontSize: 15, fontWeight: 800, color: C.primary, fontFamily: FONT, marginTop: 6 }}>{order.amount}</div>
            </div>
          );
        })}
      </div>
    </div>
  );
};

export const Scene3QRIS = () => {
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
          <span style={{ fontSize: 16, fontWeight: 600, color: C.primary, letterSpacing: 3, textTransform: "uppercase" }}>Scene 3</span>
        </div>
        <h2 style={{ fontSize: 44, fontWeight: 800, color: C.text, margin: 0, lineHeight: 1.1 }}>
          Direct QRIS & <span style={{ color: C.primary }}>Split-Order</span>
        </h2>
      </div>

      <div
        style={{
          position: "absolute",
          top: 170,
          left: 0,
          right: 0,
          display: "flex",
          justifyContent: "center",
          gap: 60,
          padding: "0 60px",
          alignItems: "flex-start",
        }}
      >
        <QRISCode frame={frame} fps={fps} />
        <div style={{ flex: 1, maxWidth: 700 }}>
          <SplitOrder frame={frame} fps={fps} />
        </div>
      </div>

      <div style={{ position: "absolute", top: 0, left: 0, width: "100%", height: 5, background: `linear-gradient(90deg, transparent, ${C.primary}, transparent)`, opacity: 0.6 }} />
      <div style={{ position: "absolute", bottom: 0, left: 0, width: "100%", height: 5, background: `linear-gradient(90deg, transparent, ${C.primary}, transparent)`, opacity: 0.6 }} />
    </AbsoluteFill>
  );
};
