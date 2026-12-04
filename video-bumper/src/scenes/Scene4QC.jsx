import {
  AbsoluteFill,
  useCurrentFrame,
  useVideoConfig,
  interpolate,
  spring,
} from "remotion";
import { C, FONT, shadow } from "../theme";

/*
 * SCENE 4: Gudang QC & Escrow Manual — 300 frames (10s)
 */

const QCStep = ({ icon, label, status, frame, delay }) => {
  const relFrame = Math.max(0, frame - delay);
  const opacity = interpolate(relFrame, [0, 15], [0, 1], { extrapolateRight: "clamp" });
  const slideY = interpolate(relFrame, [0, 15], [25, 0], { extrapolateRight: "clamp" });
  const statusFrame = Math.max(0, frame - delay - 25);
  const statusOp = interpolate(statusFrame, [0, 12], [0, 1], { extrapolateRight: "clamp" });

  return (
    <div style={{ opacity, transform: `translateY(${slideY}px)`, display: "flex", flexDirection: "column", alignItems: "center", gap: 10, width: 130 }}>
      <div
        style={{
          width: 72,
          height: 72,
          borderRadius: "50%",
          background: status === "done" ? C.greenBg : `${C.primary}10`,
          border: `2px solid ${status === "done" ? C.green + "40" : C.primary + "30"}`,
          display: "flex",
          alignItems: "center",
          justifyContent: "center",
          fontSize: 32,
          position: "relative",
        }}
      >
        {icon}
        {status === "done" && (
          <div
            style={{
              position: "absolute",
              bottom: -4,
              right: -4,
              width: 24,
              height: 24,
              borderRadius: "50%",
              background: C.green,
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              opacity: statusOp,
              transform: `scale(${interpolate(statusOp, [0, 1], [0.3, 1])})`,
            }}
          >
            <svg width="14" height="14" viewBox="0 0 14 14" fill="none">
              <path d="M3 7 L6 10 L11 5" stroke="white" strokeWidth="2" strokeLinecap="round" />
            </svg>
          </div>
        )}
      </div>
      <div style={{ fontSize: 12, fontWeight: 600, color: C.text, fontFamily: FONT, textAlign: "center", lineHeight: 1.3 }}>{label}</div>
    </div>
  );
};

const StepConnector = ({ frame, delay }) => {
  const progress = interpolate(frame, [delay, delay + 20], [0, 1], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });
  return (
    <div style={{ width: 50, height: 3, background: C.border, borderRadius: 2, position: "relative", marginTop: 35 }}>
      <div style={{ width: `${progress * 100}%`, height: "100%", background: C.green, borderRadius: 2 }} />
    </div>
  );
};

const PhotoVerification = ({ frame, fps }) => {
  const enterFrame = Math.max(0, frame - 40);
  const scale = spring({ frame: enterFrame, fps, config: { damping: 14, stiffness: 60 } });
  const opacity = interpolate(enterFrame, [0, 15], [0, 1], { extrapolateRight: "clamp" });

  const flashFrame = frame - 110;
  const flashOp = flashFrame >= 0 && flashFrame < 10 ? interpolate(flashFrame, [0, 4, 10], [0, 0.6, 0]) : 0;

  const photoFrame = Math.max(0, frame - 120);
  const photoOp = interpolate(photoFrame, [0, 15], [0, 1], { extrapolateRight: "clamp" });
  const photoRotate = interpolate(photoFrame, [0, 15], [-10, 3], { extrapolateRight: "clamp" });

  return (
    <div style={{ opacity, transform: `scale(${interpolate(scale, [0, 1], [0.6, 1])})`, position: "relative" }}>
      <div style={{ width: 400, padding: 24, background: C.surface, borderRadius: 20, border: `1.5px solid ${C.border}`, boxShadow: shadow(0.06) }}>
        <div style={{ display: "flex", alignItems: "center", gap: 10, marginBottom: 16 }}>
          <span style={{ fontSize: 20 }}>📷</span>
          <span style={{ fontSize: 16, fontWeight: 700, color: C.text, fontFamily: FONT }}>Foto Verifikasi QC</span>
        </div>

        <div
          style={{
            width: "100%",
            height: 200,
            borderRadius: 14,
            background: `linear-gradient(135deg, ${C.primary}15, ${C.primaryDark}10)`,
            border: `2px dashed ${C.border}`,
            display: "flex",
            alignItems: "center",
            justifyContent: "center",
            position: "relative",
            overflow: "hidden",
          }}
        >
          <svg width="100" height="120" viewBox="0 0 100 120" fill="none" opacity={0.3}>
            <path d="M30 25 C30 25 20 25 20 35 L17 85 C17 95 25 105 50 105 C75 105 83 95 83 85 L80 35 C80 25 70 25 70 25 Z" fill={C.primary} />
            <ellipse cx="50" cy="25" rx="21" ry="6" fill={C.primaryLight} />
          </svg>
          <div style={{ position: "absolute", inset: 0, background: "white", opacity: flashOp, borderRadius: 12 }} />
          <div
            style={{
              position: "absolute",
              inset: 10,
              borderRadius: 10,
              background: `linear-gradient(135deg, ${C.primary}25, ${C.primaryLight}20)`,
              border: `2px solid ${C.green}60`,
              opacity: photoOp,
              transform: `rotate(${photoRotate}deg)`,
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
            }}
          >
            <div style={{ padding: "6px 16px", background: C.greenBg, borderRadius: 20, fontSize: 13, fontWeight: 700, color: C.green, fontFamily: FONT, border: `1px solid ${C.green}30` }}>
              ✓ Foto QC Disetujui
            </div>
          </div>
        </div>

        <div style={{ marginTop: 14, display: "flex", flexDirection: "column", gap: 6 }}>
          {[
            { text: "Kondisi fisik baik", delay: 135 },
            { text: "Dimensi sesuai listing", delay: 150 },
            { text: "Bubble wrap + peti kayu", delay: 165 },
          ].map((item, i) => {
            const checkOp = interpolate(frame, [item.delay, item.delay + 12], [0, 1], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });
            return (
              <div key={i} style={{ display: "flex", alignItems: "center", gap: 8, opacity: checkOp, transform: `translateX(${interpolate(checkOp, [0, 1], [15, 0])}px)` }}>
                <div style={{ width: 20, height: 20, borderRadius: 6, background: C.greenBg, display: "flex", alignItems: "center", justifyContent: "center" }}>
                  <svg width="12" height="12" viewBox="0 0 12 12" fill="none">
                    <path d="M2 6 L5 9 L10 4" stroke={C.green} strokeWidth="2" strokeLinecap="round" />
                  </svg>
                </div>
                <span style={{ fontSize: 13, color: C.text, fontFamily: FONT, fontWeight: 500 }}>{item.text}</span>
              </div>
            );
          })}
        </div>
      </div>
    </div>
  );
};

const EscrowSplit = ({ frame, fps }) => {
  const enterFrame = Math.max(0, frame - 170);
  const opacity = interpolate(enterFrame, [0, 18], [0, 1], { extrapolateRight: "clamp" });

  const flowProgress = interpolate(enterFrame, [15, 80], [0, 1], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });

  const totalAmount = 1085000;
  const commission = totalAmount * 0.05;
  const artisanAmount = totalAmount - commission;

  const displayCommission = interpolate(flowProgress, [0, 0.6], [0, commission], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });
  const displayArtisan = interpolate(flowProgress, [0.3, 0.8], [0, artisanAmount], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });

  const formatRp = (n) => `Rp ${Math.round(n).toLocaleString("id-ID")}`;

  return (
    <div style={{ opacity, display: "flex", flexDirection: "column", alignItems: "center", gap: 16 }}>
      <div style={{ padding: "16px 28px", background: C.surface, borderRadius: 16, border: `2px solid ${C.primary}30`, boxShadow: shadow(0.06), textAlign: "center" }}>
        <div style={{ fontSize: 12, fontWeight: 600, color: C.textSec, fontFamily: FONT, letterSpacing: 1 }}>🏦 ESCROW BUMDES</div>
        <div style={{ fontSize: 24, fontWeight: 800, color: C.text, fontFamily: FONT, marginTop: 4 }}>{formatRp(totalAmount)}</div>
      </div>

      <div style={{ display: "flex", gap: 80, opacity: interpolate(flowProgress, [0.2, 0.4], [0, 1], { extrapolateLeft: "clamp", extrapolateRight: "clamp" }) }}>
        <span style={{ fontSize: 20, color: C.amber }}>↙</span>
        <span style={{ fontSize: 20, color: C.green }}>↘</span>
      </div>

      <div style={{ display: "flex", gap: 20 }}>
        <div
          style={{
            opacity: interpolate(flowProgress, [0.3, 0.5], [0, 1], { extrapolateLeft: "clamp", extrapolateRight: "clamp" }),
            padding: "14px 20px",
            background: C.amberBg,
            borderRadius: 14,
            border: `1.5px solid ${C.amber}30`,
            textAlign: "center",
            width: 180,
          }}
        >
          <div style={{ fontSize: 11, fontWeight: 600, color: C.amber, fontFamily: FONT }}>Komisi BUMDes 5%</div>
          <div style={{ fontSize: 20, fontWeight: 800, color: C.amber, fontFamily: FONT, marginTop: 4 }}>{formatRp(displayCommission)}</div>
        </div>
        <div
          style={{
            opacity: interpolate(flowProgress, [0.4, 0.6], [0, 1], { extrapolateLeft: "clamp", extrapolateRight: "clamp" }),
            padding: "14px 20px",
            background: C.greenBg,
            borderRadius: 14,
            border: `1.5px solid ${C.green}30`,
            textAlign: "center",
            width: 180,
          }}
        >
          <div style={{ fontSize: 11, fontWeight: 600, color: C.green, fontFamily: FONT }}>Dana Bersih Pengrajin</div>
          <div style={{ fontSize: 20, fontWeight: 800, color: C.green, fontFamily: FONT, marginTop: 4 }}>{formatRp(displayArtisan)}</div>
        </div>
      </div>
    </div>
  );
};

export const Scene4QC = () => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();

  const titleOp = interpolate(frame, [0, 20], [0, 1], { extrapolateRight: "clamp" });
  const titleX = interpolate(frame, [0, 20], [-40, 0], { extrapolateRight: "clamp" });
  const exitOp = interpolate(frame, [265, 295], [1, 0], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });

  // Slower step reveals with more spacing
  const steps = [
    { icon: "📦", label: "Terima\nBarang", delay: 15, status: frame > 60 ? "done" : "pending" },
    { icon: "🔍", label: "Inspeksi\nKualitas", delay: 40, status: frame > 85 ? "done" : "pending" },
    { icon: "📷", label: "Foto\nVerifikasi", delay: 65, status: frame > 110 ? "done" : "pending" },
    { icon: "📦", label: "Packing\nPeti Kayu", delay: 90, status: frame > 135 ? "done" : "pending" },
    { icon: "🚚", label: "Kirim ke\nPembeli", delay: 115, status: frame > 160 ? "done" : "pending" },
  ];

  return (
    <AbsoluteFill style={{ backgroundColor: C.bg, fontFamily: FONT, overflow: "hidden", opacity: exitOp }}>
      <div style={{ position: "absolute", top: 45, left: 80, opacity: titleOp, transform: `translateX(${titleX}px)` }}>
        <div style={{ display: "flex", alignItems: "center", gap: 14, marginBottom: 8 }}>
          <div style={{ width: 40, height: 4, borderRadius: 2, background: C.primary }} />
          <span style={{ fontSize: 16, fontWeight: 600, color: C.primary, letterSpacing: 3, textTransform: "uppercase" }}>Scene 4</span>
        </div>
        <h2 style={{ fontSize: 44, fontWeight: 800, color: C.text, margin: 0, lineHeight: 1.1 }}>
          Gudang QC & <span style={{ color: C.primary }}>Escrow Manual</span>
        </h2>
      </div>

      <div style={{ position: "absolute", top: 170, left: 0, right: 0, display: "flex", justifyContent: "center", alignItems: "flex-start", gap: 0 }}>
        {steps.map((step, i) => (
          <div key={i} style={{ display: "flex", alignItems: "flex-start" }}>
            <QCStep icon={step.icon} label={step.label} status={step.status} frame={frame} delay={step.delay} />
            {i < steps.length - 1 && <StepConnector frame={frame} delay={step.delay + 25} />}
          </div>
        ))}
      </div>

      <div style={{ position: "absolute", top: 380, left: 0, right: 0, display: "flex", justifyContent: "center", gap: 50, padding: "0 60px", alignItems: "flex-start" }}>
        <PhotoVerification frame={frame} fps={fps} />
        <EscrowSplit frame={frame} fps={fps} />
      </div>

      <div style={{ position: "absolute", top: 0, left: 0, width: "100%", height: 5, background: `linear-gradient(90deg, transparent, ${C.primary}, transparent)`, opacity: 0.6 }} />
      <div style={{ position: "absolute", bottom: 0, left: 0, width: "100%", height: 5, background: `linear-gradient(90deg, transparent, ${C.primary}, transparent)`, opacity: 0.6 }} />
    </AbsoluteFill>
  );
};
