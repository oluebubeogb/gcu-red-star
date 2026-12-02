# Changes: covers, immersive reader, typography, icons, palette, motion, members

## 1. Magazine covers (seed editions)
- Optimised the three supplied covers (~2 MB PNG each, 1055×1491) into `resources/seed/covers/`:
  `{name}.webp` (1055w, ~120–150 KB), `{name}-thumb.webp` (480w, ~45 KB), `{name}-og.jpg` (800w JPEG for link previews). Portrait aspect kept.
- Mapping (by seed slug, in `DemoData::editionBlueprints()` → `cover_art`):
  | Seed edition | Cover art |
  |---|---|
  | Homecoming 2025 (`homecoming-2025`) | `homecoming-2025` (alumnus in red blazer) |
  | Inter-House Sports 2024 (`inter-house-sports-2024`) | `inter-house-sports-2024` (runner at the tape) |
  | Founders' Day 1976 (`founders-day-1976`) | `founders-day-2025` (closest match: the cover reads "Founder's Day 2025, Vol. 1 No. 1"; seed title/year left unchanged) |
- `SeedArt::bundledCover()` writes `cover.webp`, `cover-thumb.webp` and `cover-og.jpg` into storage; falls back to the generated cover if art is missing.
- `Edition::coverThumbUrl()` / `coverVariantKey()` (only checked for `seed/` keys, so uploads cost no extra storage calls).
  Cards use the thumb with `srcset`; `/editions/{slug}/cover` (og:image) now prefers the JPEG variant; added `og:image:alt` + `twitter:image`.
- Covers show on: home hero (latest edition, replaces "coming soon" card), edition cards (5:7 frame), edition detail, and as the first page of the reader.
- New command `php artisan redstar:seed-covers` to apply the covers to already-seeded editions without re-seeding (touches `is_demo` rows only).

## 2. Immersive reader (`resources/js/Components/ImmersiveReader.vue`)
- "Start reading" (detail page), tapping the cover, the "Fullscreen" toolbar button or clicking a page opens it.
- Fullscreen API (incl. webkit prefix); CSS fixed 100dvh overlay fallback for iPhone Safari. Site chrome hidden, body scroll locked, theme-color matched.
- Cover is page 0, then pages. Prev/next live in the footer bar only (no duplicate buttons), plus tap zones (left/right third), swipe and keyboard (←/→, PageUp/Down, Space, Home/End, Esc).
- Follow-up: removed the floating side prev/next arrows and the in-text "Next page" button at the end of each Text page; the footer bar's prev/next remain. "End of edition" note kept on the last page.
- Page indicator, scrubber + thin progress line. Controls auto-hide after ~3 s and return on tap / mouse move. Exit button; leaving native fullscreen closes the reader.
- Original pages or Text (Comfort Reading) mode; Aa settings: text size, Serif/Sans, light/sepia/dark (remembered per device). Safe-area insets respected; reduced motion honoured.

## 3. Reading typography
- `.reading` style: Literata, 18px mobile / 19px desktop (scalable), line-height 1.7, ~66ch measure, high-contrast ink, hyphenation, balanced headings. Used inline and in the reader.

## 4. Sitewide fonts
- UI/body: Plus Jakarta Sans (system-ui fallback stack); headings: same sans, heavy and tight.
- Masthead ("The Red Star" wordmark/hero): Playfair Display. Reading: Literata. Served from Bunny Fonts (privacy-friendly Google Fonts mirror the project already used) with `display=swap` + preconnect.
- Decorative serif body copy elsewhere switched to the sans for a social-app feel.

## 5. Icons
- `resources/js/Components/Icon.vue`: one self-hosted, inline SVG set (Lucide-style outline paths, ISC), em-sized, `aria-hidden` unless labelled. No new dependency.
- Added to nav (desktop + mobile menu), header buttons, footer links, section eyebrows across pages, edition meta (date, volume, issue, pages, read time, access), buttons (download, bookmark, offline, print, share/fullscreen, tag), reader controls, member meta and contribution lists.
- `InputLabel` picks an icon from the field id (email, password, name, username, house, years…) so every form gets label icons; `icon` prop overrides.

## 6. Premium palette
- One tonal palette from brand red/maroon/gold as CSS variables (`--rs-milk`, `--rs-card`, `--rs-tint`, `--rs-blush`, `--rs-gold-soft`, `--rs-shadow-soft/lift`) feeding Tailwind colours `milk`, `card`, `tint`, `blush`, `gold` and shadows `soft`, `lift`.
- White cards → warm `bg-card shadow-soft` everywhere; tinted section backgrounds (`.section-tint/.section-blush/.section-gold`); `.eyebrow` and `.icon-badge` helpers.

## 7. Motion
- Scroll reveal (existing IntersectionObserver `Reveal`) now with staggered delays; card hover lifts with soft shadow and cover zoom; button micro-interactions (lift, arrow nudge); directional page-turn transitions in the reader; settings sheet fade. Transform/opacity only; all disabled under `prefers-reduced-motion`.

## 8. Members: pronouns removed
- Pronouns no longer shown after @username or anywhere in the UI, and no longer sent in member cards. The profile form field was removed from the UI.
  The `users.pronouns` column, seed value and validation rule are untouched (no schema/data change).

## 9. Members: contributions
- `App\Support\Contributions` builds, from existing data only: accepted submissions by kind (articles, poems, photographs, letters, news), people tagged in the archive, editions published (uploaded_by), AI summaries reviewed/approved, credited sponsorships, and (owner only) submissions in review.
- Member profile: "Contributions to The Red Star" with icon count chips and item lists linking to the edition/page (accepted pieces link to an archive search for their title, as submissions have no public page).
- Any type with 0 is omitted; with no contributions at all the whole section is hidden. The old "0 accepted contributions" pill is gone; student badges kept.
- Member lists (sets, houses, homecoming) show non-zero "published" / "tagged" counts on each member chip.

## 10. Brand mark clean-up
- Home hero "GCU · Founded 1929" label is now plain text: no tinted pill background and no star icon.
- Removed the red star icon from the right of the footer's bottom bar.
- Checked other placements: the header/footer wordmark (badge image + "The Red Star", no background chip), mobile menu and reader carry no such mark; nothing else changed.

## 11. Round 3
- **Mobile menu grid:** menu items are tiles (icon + label) in a responsive grid: 2 columns on phones, 3 from 560px, 4 on tablets (≥768px), with generous gaps/padding; Sign in / Join free sit in a 2-column row below. Desktop nav unchanged (≥1024px).
- **Old Boy of the Month:** two columns: circular avatar (initial fallback) | name on line 1, then a row with set (calendar icon) and house (shield icon).
- **Edition card hover:** the card link now has inner padding and a soft card background on hover/focus, so the cover, tags and title sit inside the hover container (≈14–16px from its edge on all sizes); a negative margin keeps the grid alignment unchanged.
- **Notices with images:** notices and ads already had an optional `ads.image_path` column and an optional image upload on the public Advertise form, so **no new migration** was needed. New `NoticeCard` shows the image on top of the notice; tapping it opens a detail dialog with the full image and text. Notices without images render as before.
  HQ → Commerce → Ads & notices gains **Add / Replace / Remove image** per ad or notice (`POST/DELETE /hq/commerce/ads/{ad}/image`, JPG/PNG/WebP ≤ 4 MB). Sponsored banners (`AdCard`) show their image (side-by-side on desktop for the homepage banner). Sponsorships already supported logos.
- **Seed photos** (`resources/seed/images/`, WebP plus JPEG fallback served through `<picture>`; the sources were already small 516×387 JPEGs, ~42–47 KB each):
  - `homecoming-sponsor-red-blazers` → the homepage Homecoming banner sponsored by **GCUOBA Class of 1976** ("Come home in December").
  - `notice-class-of-83` → the "Congratulations to the Class of 1975" notice. The title is kept (the Class of 1975 is being congratulated); the attribution is now **GCUOBA Class of 1983 ('83)** and the text reads "…the GCUOBA Class of '83 congratulates the Class of 1975…".
  - `SeedArt::bundledImage()` + `DemoData::SEED_IMAGES`; `Ad::card()` adds `image_fallback`.
- **After deploying:** run `php artisan redstar:seed-covers` once. It now also applies these photos (and the Class of '83 attribution) to the existing demo banner/notice, along with the edition covers. It only touches `is_demo` rows.

## Tests
- New: `tests/Feature/SeedCoversTest.php` (covers, seed photos, Class of '83 attribution, command refresh, HQ image upload/remove), `tests/Feature/ContributionsTest.php`. Updated `Phase7Test` (pronouns no longer in the member payload).
- Note: run `npm run build` before `php artisan test` (pages assert against the Vite manifest).

## 11. Home hero stack, sponsored banner, notice icon
- Hero magazines: the two flat brown/pink rectangles behind the latest cover are replaced by the latest three edition covers (`latest` from `PublicController::home()`, items with `cover_url`). Stacked and slightly rotated on desktop (real covers peeking, with shadows). On small screens they fan out (left −8°, centre upright, right +8°) so all three are visible without horizontal overflow. If fewer than three covers exist, earlier ones are reused and slightly dimmed. "Read the latest →" stays on the front cover. The empty state uses three copies of the badge card instead of colour blocks.
- Sponsored `AdCard`: when an image is present the photo fills the card; a dark gradient rises from the bottom and the sponsored label, title, body and CTA sit in the lower ~40–50% in white. Banner and sidebar variants share this treatment; ads without an image keep the previous text card.
- Notice card: the small star icon next to the Congratulations label is removed (the heart on obituaries is unchanged).

## 12. Edition actions, reader toolbar, magazine footer
- **Reader toolbar** (on the edition page, above the current page): two compact lines that stay within a ~360px phone width, no wrap or horizontal overflow.
  - Line 1 is icon-only: Original pages, Comfort Reading, Fullscreen, Share, Bookmark page. Active mode uses the maroon fill; a bookmarked page keeps a soft blush fill. Each control has `title` / `aria-label` and a small CSS tooltip on hover or keyboard focus.
  - Share opens the device share sheet (`navigator.share`). If that is not available (or is dismissed with an error other than cancel), the page URL is copied and a brief “Link copied” tip is shown; if the clipboard is also unavailable, it falls back to a WhatsApp share link. The old green WhatsApp button is no longer used here.
  - Line 2 is a cream pill: left chevron, a numeric text input for the current page (e.g. **1** of 6 — an `<input type="text" inputmode="numeric">`, not a dropdown), then the right chevron. Enter or blur jumps to that page (clamped to 1…total; invalid input reverts). The field stays in sync with the chevrons, swipe and keyboard. Chevrons are disabled at the ends. The old `<select>` is removed.
- **Under the magazine description:** Start reading, Share, Save for offline, Download PDF and Order a printed copy are icon-only, all the same soft cream/stone button (no red / green / black / brown fills). Start reading uses the open-book icon and still opens the immersive reader; Order a printed copy uses a cart icon, with the ₦ price (or “sold out”) in the tooltip. Existing show/hide rules, offline progress and saved state are unchanged. “Sign in to download or bookmark” is now a short text line under the icons.
- **Footer:** the old Previous / Next *page* buttons are replaced by **Previous magazine** and **Next magazine**, linking to the adjacent published editions (`prevEdition` / `nextEdition` from `PublicController`). A missing neighbour is hidden. Labels wrap cleanly on a narrow phone; the edition title is in the link `title`. Page turning stays in the reader toolbar (and in the immersive reader).


## 13. Real sponsor logos in the seed
- Bundled logos for Class of 1975, Wareham House Old Boys and Umuahia Hills Legal Practice in `resources/seed/images/logo-*.webp|jpg`.
- `DemoData::SEED_LOGOS` / `bundledLogo()` use them when seeding sponsors (and the Umuahia Hills Legal Practice listing).
- `php artisan redstar:seed-covers` now also swaps the logos onto already-seeded demo sponsors/listing (demo rows only).

## 14. Cream dropdowns and form spacing
- **Custom dropdown:** every `<select>` in `resources/js` is replaced by a reusable `SelectField` (`resources/js/Components/SelectField.vue`). Native option popups cannot be styled, so this is a cream pill/rounded trigger (subtle border, maroon focus ring, chevron that rotates when open) and a floating cream panel with a soft shadow, rounded corners, hover/active blush tint and a maroon check on the selected option. The panel is teleported to `body`, matches the trigger width, flips upward when there is no room below, scrolls when long, and sits above cards (`z-index: 80`). Keyboard: Arrow keys, Enter/Space, Escape, Home/End, and type-ahead. Click-outside closes it. ARIA combobox/listbox roles are set. `v-model`, `@change` (`$event.target.value`), `disabled`, `placeholder`, `name`/`required` (visually hidden native `<select>` for form posting and validation) and an optional `options` prop all work; the default slot still accepts the same `<option>` children, so existing markup could be swapped with only a tag and import change. Compact `size` / `rounded-full` classes on filter bars and HQ tables keep the smaller pill look.
- **Native fallback:** any remaining native `select` in `app.css` gets the same cream field, rounded corners, maroon focus ring and a custom chevron (`appearance-none` + background-image). The hidden select inside `SelectField` is excluded.
- **Sponsor and other form cards:** inputs, selects, file inputs and textareas were hugging the card edge (grid children default to `min-width: auto`, and a native select's min-content width is the longest option, so the field overflowed a phone-width card). The sponsor and advertise forms now have inner padding `p-5 sm:p-7`, every field is `w-full min-w-0 max-w-full box-border`, labels are block with `mt-2` to the control, vertical spacing is `gap-y-5`, the “Choose File” button is a cream/maroon pill (`.rs-file`), and the Paystack note + Pay button wrap with spacing. The same card padding and field treatment is applied on Advertise, the print-order form, the business listing form, member submissions, and the HQ edition form, so they do not overflow at 360–390px.

## 15. Scroll or page reading
- A new icon-only control on the reader toolbar (and in the fullscreen reader) switches between **Page mode** (the existing left/right paging, default) and **Scroll mode**. The tooltip / `aria-label` reads “Page mode” or “Scroll mode” to match the current state. The icon is columns in page mode and up/down arrows in scroll mode. The choice is remembered in `localStorage` as `redstar.reader.mode` (guarded for private mode / missing storage) and is shared between the inline reader and the fullscreen reader.
- In scroll mode, Original pages are stacked in a continuous vertical column (`loading="lazy"`, reserved aspect ratio from each page’s width/height so a long magazine does not jump as images load). Comfort Reading is one continuous article. There is no magazine name, “Page N” label or divider line between pages — only generous vertical space (`clamp(3.5rem, 7vw, 5rem)` on text, `clamp(3rem, 6vw, 5rem)` between original-page images, which keep their existing soft shadow). A visually hidden “Page N” heading remains for assistive tech, and `data-rs-page` anchors still feed the IntersectionObserver. Chevrons and the page-number input on toolbar line 2 stay; they smoothly scroll to that page (or jump instantly when the visitor prefers reduced motion). The observer keeps the input, bookmark, tags, audio and the `?page=` URL in sync with the page currently in view.
- Fullscreen: the same stacked scroll, with the cover as the first item when present. Horizontal swipe-to-turn is disabled in scroll mode so vertical scrolling is not stolen; the footer chevrons, scrubber, keyboard and left/right tap zones still move between pages. The setting also appears in the Aa sheet.
- Toolbar line 1 is slightly tighter on phones (36px icons) so six controls still fit a 360px width without wrapping or overflow.

## 16. Fullscreen toolbar on small screens
- In the immersive reader, the magazine title and “1 / 6” block after the close button is hidden below 640px. The top bar is **Close**, then the Pages/Text toggle, then scroll-mode and text-size. The footer already shows the current page and total, so nothing is lost. From `sm` (640px) up, the title and page count stay in the top bar.
- The dialog keeps an `aria-label` of “Reading” plus the magazine title, and a visually hidden `aria-live` region still announces the page indicator. The Pages/Text control is always in the top bar (it used to appear only from `sm` up, with a duplicate in the Aa sheet on phones); the duplicate settings row is removed. The mode pill is slightly tighter below 640px so the bar fits 360–390px without overflow.

## 17. Profile photos for the seeded members
- All 25 seeded members now get a real, age-matched profile photo instead of a coloured-initials tile. Students are teenage boys (JSS1 ≈ 11 up to SS3 ≈ 16–17), Old Boys follow their admission year (admitted 1962 ≈ 75, 1965 ≈ 72, 1968 ≈ 69, 1975/76 ≈ 61–65, 1990 ≈ 47, 1998 ≈ 39, 2012 ≈ 25), and the three teachers and three friends of the College are adult men. Photos are free-licence Pexels portraits (mostly Nigerian subjects), cropped square on the face at 400×400 and saved as `resources/seed/images/avatars/{name-slug}.webp` plus a `.jpg` fallback. Source page, photographer and licence for every image are in `resources/seed/images/avatars/CREDITS.md`. No photo is used twice.
- `DemoData::bundledAvatar($name, $username)` copies the photo to `seed/avatars/{username}-photo.webp` (+ `-photo-fallback.jpg`). The key is new on purpose, so browsers never keep showing the old initials tile from the same URL. Seeding falls back to the initials tile for any name without a bundled photo, and purging a seed now also removes the fallback JPG.
- `php artisan redstar:seed-covers` now also refreshes members that are already seeded: only `is_demo` users, matched by name, and only those still on a seeded avatar (none, or a `seed/…` key). A photo a seeded member uploaded themselves, and every real member, is never touched. It prints `Updated N member photo(s).`
- New feature test `tests/Feature/SeedAvatarsTest.php`: every roster name has a unique 400×400 photo; seeding 25 members stores each photo and purging removes it; the command updates demo members only.
- The photos are stock images of real people used as illustrations for fictional demo accounts. Do not present them as the people named on the site.
