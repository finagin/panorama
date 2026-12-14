# Panorama

Split a panorama into consecutive Instagram JPEG slides. Supports HEIC/HEIF through ImageMagick.

```sh
docker compose build
docker compose run --rm panorama IMG_1234.HEIC
docker compose run --rm panorama --quality=95 --output=./output IMG_1234.HEIC
```

The slide count is selected automatically to get as close as possible to the ideal 4:5 aspect ratio, within a limit of 20 slides. Each slide has an aspect ratio between 0.8 and 1.91 and a width of 1080 pixels. The whole panorama is resized once before splitting, with only pixel rounding affecting proportions. No cropping or padding of the panorama. Images requiring more than 20 slides or falling outside the permitted aspect ratio are rejected. Options must precede the input path.

Output files are numbered left to right. Existing files with the same names are overwritten. Metadata is stripped except ICC profiles. HDR and wide-gamut color handling require validation on real photographs.

Docker build and HEIC decoding were validated using IMG_3894.HEIC.
