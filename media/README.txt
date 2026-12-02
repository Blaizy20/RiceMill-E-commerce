Place real media files (images and videos) inside this folder to replace the
built-in SVG sample visuals across the website.

Examples:
- media/hero-field.mp4
- media/sack-jasmine.jpg
- media/grains-jasmine.mp4
- media/stage-0.mp4 ... media/stage-7.mp4
- media/dish-sinangag.jpg
- media/miller-interview.mp4

After placing files here, add their relative paths to $MEDIA_FILES inside:
  includes/config.php

If a file is missing or fails to load, the website automatically falls back to
the layered SVG sample visual.
