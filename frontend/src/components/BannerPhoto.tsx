/**
 * Full-width photo behind a page header, with a light, even tint so white text on it stays readable.
 * `image` is the path without its size: `-960.webp` and `-1920.webp` versions must exist.
 */
export default function BannerPhoto({ image, position = 'center' }: { image: string; position?: string }) {
  return (
    <>
      <img
        src={`${image}-1920.webp`}
        srcSet={`${image}-960.webp 960w, ${image}-1920.webp 1920w`}
        sizes="100vw"
        alt=""
        className="absolute inset-0 h-full w-full object-cover"
        style={{ objectPosition: position }}
      />
      <div className="absolute inset-0 bg-black/60 sm:bg-black/50" />
    </>
  );
}
