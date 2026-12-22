# Minimal PHP visitor counter + page-load ASCII artwork

This is intentionally plain: PHP, one `<pre>`, JSON state files, and a
folder of text artworks. There is no CSS, JavaScript, framework, or animation.

## What happens on each page load

1. The page-load counter increases by one.
2. Exactly one additional character of the current artwork is revealed.
3. The current filename and character position are saved in
   `data/artwork.json`.
4. When an artwork has been fully revealed, its saved artwork state is cleared
   on the next page load.
5. A different random `.txt` artwork is selected (when more than one exists),
   and its first character is revealed on that same page load.

The artwork is shared by everyone. If one visitor loads the page, the next
visitor sees the next character. Refreshing the page also reveals one more
character.

## Files

- `index.php` — counts the page load and reveals one additional character.
- `visitor.php` — updates the visitor totals.
- `art/*.txt` — source artwork files. Add as many as you like.
- `data/visitors.json` — total and daily page-load counts.
- `data/artwork.json` — current artwork filename and character position.

The JSON files are created automatically if they do not exist.

## Add more artwork

Put plain text files in `art/`, for example:

    art/garden.txt
    art/city.txt
    art/night.txt

The script randomly chooses among these files when the current artwork has
been fully revealed. If more than one file exists, it avoids immediately
choosing the artwork that just finished. Keep spaces and line breaks in the
text files as you want them to appear.

## How the artwork state works

`data/artwork.json` contains something like:

    {
        "file": "garden.txt",
        "position": 42
    }

That means the page is currently showing the first 42 characters of
`garden.txt`. The state is locked while it is updated, helping prevent
simultaneous page loads from overwriting one another.

When the saved position reaches the end of the artwork, the next page load
first clears the old JSON state, chooses another artwork, reveals its first
character, and saves the new filename and position.

The text is split into Unicode characters, so a character such as `♣` is
treated as one character rather than multiple UTF-8 bytes.

## Visitor totals

`data/visitors.json` contains something like:

    {
        "total": 12,
        "days": {
            "2026-12-22": 12
        }
    }

It stores total page loads and page loads per date. It does not store IP
addresses, cookies, or personal identifiers.

## Notes

- One page load reveals one additional character.
- All visitors share the same artwork progress.
- When an artwork is complete, the following page load starts a different
  random artwork at character one (if multiple artwork files are available).
- The `data` directory must be writable by the Apache/PHP user (`www-data`
  on a typical Raspberry Pi OS installation).
- If tracking fails, the page still loads, but the visitor counter may not
  update.
