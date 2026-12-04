import { Composition } from "remotion";
import { BumperVideo } from "./BumperVideo";

export const RemotionRoot = () => {
  return (
    <>
      <Composition
        id="KriyaDesaBumper"
        component={BumperVideo}
        durationInFrames={1800}
        fps={30}
        width={1920}
        height={1080}
      />
    </>
  );
};
