=== Proteus Image Cropper - Exact-Size Images for Your Media Library ===
Contributors: signalhousedigital
Tags: crop, resize, image, media library, upload
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Upload an image, crop and scale it to an exact size, and save the finished file straight to the Media Library.

== Description ==

Most image tools in WordPress work on images that are already in your Media Library. That means the oversized original goes in first, and you trim copies of it afterwards.

Proteus Image Cropper works the other way round. You drop in a photo, frame it at the exact size you need, and only the finished image is saved. The original upload is never kept.

**How it works**

1. Go to **Media › Cropper[Next]**.
2. Drop in a JPEG, PNG or WebP image.
3. Pick a size preset (or type a custom size).
4. Drag to move and scroll to zoom until the shot is framed the way you want.
5. Add a file name, title and alt text, then click **Crop and save**.

You can save several sizes from the same photo without uploading it again.

**Features**

* Your own size presets, such as "Hero 1920 × 1080" or "Product 960 × 960"
* Exact-size output: the frame is locked to the preset's shape
* JPEG or WebP output with a quality setting
* Clean file names, title, alt text and caption set before saving
* Camera photos turned upright automatically
* Warns when a crop is smaller than the output and would be enlarged
* Uses Imagick for best quality, and falls back to GD on any other host
* Large outputs are not given an extra "-scaled" copy
* Works with any theme or page builder (Divi, Elementor, Gutenberg and others)

**Works well with**

* *Proteus Images - Faster Divi Sites with WebP*: creates WebP copies of everything you save
* *Proteus Media Renamer*: tidies the names of images already in your library

== Installation ==

1. Upload the plugin through **Plugins › Add New › Upload Plugin**, or install it from the plugin directory.
2. Activate it.
3. Open **Media › Cropper[Next]**.
4. Optional: open the **Settings** tab to set up your own sizes and defaults.

== Frequently Asked Questions ==

= Is the original image kept? =

No. The original is uploaded to a temporary location, processed, and discarded at the end of the request. Only the finished image is added to the Media Library.

= Who can use it? =

Anyone who can upload files (Authors and above). Only Administrators can change the presets and defaults.

= Can I use iPhone photos? =

iPhones often save photos as HEIC, which most browsers can't open. Set your iPhone camera to "Most Compatible" or convert the photo to JPEG first.

= Why does it say my crop will be enlarged? =

The part of the photo inside the frame has fewer pixels than the output size, so it has to be stretched to fit, which can look soft. Zoom out or use a larger original. Administrators can block enlarging altogether in the defaults.

= What happens if I deactivate the plugin? =

Every image you've saved stays in the Media Library as a normal image. Deleting the plugin removes only its presets and settings.

== Screenshots ==

1. The Crop tab: choose an image, pick a size, frame the shot and save it to the Media Library.
2. Settings: your own size presets, output format, quality and enlarging rules.

== Changelog ==

= 1.0.0 =
* First public release.
* Proteus look and feel, with Crop and Settings tabs.

= 0.1.0 =
* First test release.
