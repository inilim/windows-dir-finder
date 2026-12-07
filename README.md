# Windows Dir Finder
> Fast file and directory lookup on Windows via the native `dir` command.
> API inspired by [Symfony Finder](https://symfony.com/doc/current/components/finder.html).

[![PHP Version](https://img.shields.io/badge/php-%5E8.4%20%7C%20%5E8.5%20%7C%20%5E8.6-blue.svg)](#requirements)
[![License](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)
[![Platform](https://img.shields.io/badge/platform-Windows-lightgrey.svg)](#requirements)

---

## About

`inilim/windows-dir-finder` is a library for traversing the Windows filesystem. Unlike classical implementations that rely on `readdir` / `RecursiveDirectoryIterator`, it runs the system `dir /s /a` command **in a single call** and parses its output, streaming `SplFileInfo` objects.

This gives you:

- **Speed** - one system call instead of thousands of `stat` calls.
- **Laziness** - entries are read from the buffer as you iterate; memory stays flat on large trees.
- **Flexible filtering** - filters are applied both at the whole-output level (`preg_replace`) and per entry.
- **Familiar API** - the interface is close to `Symfony\Component\Finder\Finder`.

> ⚠️ The library works **on Windows only** and relies on the output of the `dir` command (available in all modern versions of Windows).

---

## Requirements

| Component | Version |
|-----------|---------|
| PHP | `^8.4` \| `^8.5` \| `^8.6` |
| OS | Windows (`dir` command in `PATH`) |
| Extensions | standard (no exotic ones) |

---

## Installation

```bash
composer require inilim/windows-dir-finder
```

---

## Quick Start

```php
use Inilim\WinDirFinder\WinDirFinder;

$finder = new WinDirFinder();

$finder
    ->in('D:/projects')
    ->files()
    ->nameContains('.php');

foreach ($finder as $file) {
    echo $file->getRealPath() . PHP_EOL;
}
```

By default, `WinDirFinder` searches **both files and directories**, ignoring hidden items and VCS directories:

```php
// equivalent to
$finder = (new WinDirFinder())
    ->ignoreDotFiles(true)
    ->ignoreVCS(true);
```

---

## Usage Examples

### Files only, or directories only

```php
$finder->files();       // search files only
$finder->directories(); // search directories only
```

### Multiple root directories

```php
$finder->in([
    'D:/projects',
    'D:/work',
    'C:/Users/me/Documents',
]);
```

Duplicate paths are rejected with `InvalidArgumentException`.

### Filtering by name

`nameContains()` (substring), `nameRegex()` (regex), and `nameGlob()` (glob) form a **single inclusion group** — a file is included if it matches **at least one** pattern from any method (OR logic, same as Symfony Finder):

```php
$finder
    ->nameContains('.php')              // substring inclusion
    ->nameRegex('/^src.*/')             // regex inclusion (OR with nameContains)
    ->nameGlob('Test*')                 // glob inclusion (OR with nameContains and nameRegex)
    ->notNameContains('Helper.php')     // substring exclusion
    ->notNameRegex('/^\./')             // regex exclusion (OR with notNameContains)
    ->notNameGlob('*.bak');             // glob exclusion (OR with notNameContains and notNameRegex)
```

> ⚠️ **Difference from Symfony Finder:**
> In Symfony Finder, `name()` accepts both glob patterns (e.g., `*.php`) and regular expressions.
> In `WinDirFinder`, `nameContains()` performs a **strict substring** match, regex matching is explicitly separated into `nameRegex()`, and glob matching into `nameGlob()`.
> This design avoids ambiguity and glob-to-regex conversion overhead.
> For example, to find all PHP files, use `->nameContains('.php')` (substring), `->nameGlob('*.php')` (glob), or `->nameRegex('/\.php$/')` (regex).

`notNameContains()`, `notNameRegex()`, and `notNameGlob()` form a **single exclusion group** — a file is excluded if it matches **any** pattern from any method.

### Filtering by path

`pathContains()`, `pathRegex()`, and `pathGlob()` form a **single inclusion group** (OR). `notPathContains()`, `notPathRegex()`, and `notPathGlob()` form a **single exclusion group** (OR):

```php
$finder
    ->pathContains('/src/')                 // path inclusion (substring)
    ->pathRegex('/\/tests?\//')             // path inclusion (regex, OR with pathContains)
    ->pathGlob('*/src/*')                   // path inclusion (glob, OR with pathContains and pathRegex)
    ->notPathContains('/vendor/')           // path exclusion (substring)
    ->notPathRegex('/\/cache\//')           // path exclusion (regex, OR with notPathContains)
    ->notPathGlob('*/cache/*');             // path exclusion (glob, OR with notPathContains and notPathRegex)
```

### Filtering by glob pattern

`nameGlob()`, `notNameGlob()`, `pathGlob()`, and `notPathGlob()` provide glob-based matching, which is often more intuitive than regex for simple wildcard patterns:

```php
$finder
    ->nameGlob('*.php')           // files ending with .php
    ->nameGlob('Test?*.php')      // files starting with "Test" followed by at least one char
    ->notNameGlob('*.bak')        // exclude backup files
    ->pathGlob('*/src/*')         // match paths containing /src/
    ->notPathGlob('*/cache/*');   // exclude paths containing /cache/
```

Glob patterns support:
- `*` — matches any sequence of characters (including empty)
- `?` — matches any single character
- `[abc]` — matches any character in the set
- `[!abc]` — matches any character **not** in the set

> 💡 `nameGlob()` belongs to the **name inclusion** group (OR with `nameContains()` and `nameRegex()`).
> `notNameGlob()` belongs to the **name exclusion** group (OR with `notNameContains()` and `notNameRegex()`).
> Same applies to path glob methods.

> 💡 **Is glob needed for path filtering?**
> Glob is useful for simple path patterns like `*/vendor/*` or `*/tests/*` that are more readable than the equivalent regex.
> For complex path patterns (lookaheads, alternations, etc.), `pathRegex()` is more powerful.
> Both approaches coexist and can be combined freely.

### Filtering by depth

`depth()` restricts results to entries at specific directory depths relative to the search root. Depth 0 means entries directly in the search root, depth 1 means entries in immediate subdirectories, and so on:

```php
$finder
    ->depth(0)             // only entries directly in the search root
    ->depth([0, 1])        // entries at depth 0 and 1
    ->depth([0, 2, 4]);    // entries at depths 0, 2, and 4
```

> 💡 The depth is calculated per search root. When using multiple `in()` directories, each root has its own independent depth 0.

### Ignoring VCS and hidden files

```php
$finder
    ->ignoreVCS(true)       // .git, .svn, .hg, _darcs, etc.
    ->ignoreDotFiles(true); // anything starting with a dot
```

The VCS pattern list is extensible:

```php
use Inilim\WinDirFinder\WinDirFinder;

WinDirFinder::addVCSPattern(['.idea', '.vscode', '.fleet']);
```

### Sorting

```php
$finder
    ->sortByName()                 // by name, case-insensitive
    ->sortByName(true)             // natural sort
    ->sortBySize()                 // by size
    ->sortByModifiedTime()         // by mtime
    ->sort(static fn($a, $b) => $a->getFilename() <=> $b->getFilename())
    ->reverseSorting();            // reverse order
```

> 💡 When sorting is enabled, `getIterator()` returns an `ArrayIterator`,
> i.e. all results are materialized in memory.

### Counting without a full traversal

```php
$count = count($finder);           // int
```

`count()` uses the summary lines of `dir` (`N File(s)`, `N Dir(s)`),
so it does not require a full tree walk.

### Materializing to an array

```php
$files = $finder->toArray();       // SplFileInfo[]
```

### Accessing the raw `dir` output

```php
foreach ($finder->yieldOutputs() as $output) {
    /** @var \Inilim\WinDirFinder\Output $output */
    echo $output->path_to_dir . PHP_EOL;
    // $output->value - raw dir response text
    // $output->mode  - current mode
}
```

---

## Result Object: `SplFileInfo`

Every entry is an extension of the native `\SplFileInfo`
(`Inilim\WinDirFinder\SplFileInfo`) with additional fields:

| Property | Type | Description |
|----------|------|-------------|
| `output_pathname` | `string` | Full path to the file/directory |
| `output_filename` | `string` | Name without path |
| `output_is_dir` | `bool` | `true` - directory, `false` - file |
| `output_size` | `?int` | Size in bytes for files, `null` for directories |
| `output_modified_at` | `\DateTimeImmutable` | Last modification time |
| `search_dir` | `string` | Root directory where the entry was found |

Example:

```php
foreach ($finder as $item) {
    printf(
        "%-30s %s %s\n",
        $item->output_filename,
        $item->output_is_dir ? '[DIR] ' : '[FILE]',
        $item->output_is_dir
            ? $item->output_modified_at->format('Y-m-d H:i')
            : $item->output_size . ' B'
    );
}
```

---

## API Reference

### `WinDirFinder`

| Method | Description |
|--------|-------------|
| `__construct()` | Creates a finder with mode `FILES_AND_DIRS \| IGNORE_DOT_FILES \| IGNORE_VCS_FILES` |
| `static addVCSPattern(string\|array $pattern): void` | Adds VCS patterns to the global list |
| `in(string\|array $dirs): self` | Sets search directories (throws `InvalidArgumentException` if a path does not exist) |
| `files(): self` | Files only |
| `directories(): self` | Directories only |
| `ignoreDotFiles(bool $ignore): self` | Toggles ignoring hidden files |
| `ignoreVCS(bool $ignore): self` | Toggles ignoring VCS directories |
| `name(string\|array $names): self` | **Deprecated**. Use `nameContains()` |
| `nameContains(string\|array $names): self` | Match by name (substring) |
| `nameRegex(string\|array $regexes): self` | Match by name regex |
| `nameGlob(string\|array $globs): self` | Match by name (glob) |
| `notName(string\|array $names): self` | **Deprecated**. Use `notNameContains()` |
| `notNameContains(string\|array $names): self` | Exclude by name (substring) |
| `notNameRegex(string\|array $regexes): self` | Exclude by name regex |
| `notNameGlob(string\|array $globs): self` | Exclude by name (glob) |
| `path(string\|array $paths): self` | **Deprecated**. Use `pathContains()` |
| `pathContains(string\|array $paths): self` | Match by path (substring) |
| `pathRegex(string\|array $regexes): self` | Match by path regex |
| `pathGlob(string\|array $globs): self` | Match by path (glob) |
| `notPath(string\|array $paths): self` | **Deprecated**. Use `notPathContains()` |
| `notPathContains(string\|array $paths): self` | Exclude by path (substring) |
| `notPathRegex(string\|array $regexes): self` | Exclude by path regex |
| `notPathGlob(string\|array $globs): self` | Exclude by path (glob) |
| `depth(int\|int[] $depths): self` | Filter by directory depth relative to search root |
| `sort(\Closure(SplFileInfo,SplFileInfo):int $callback): self` | Custom sort |
| `sortByName(bool $useNaturalSort = false): self` | Sort by name |
| `sortBySize(): self` | Sort by size |
| `sortByModifiedTime(): self` | Sort by mtime |
| `reverseSorting(): self` | Reverse order |
| `getIterator(): \Traversable` | Entry iterator |
| `count(): int` | Number of entries |
| `toArray(): SplFileInfo[]` | Array of entries |
| `yieldOutputs(): \Generator` | Stream of raw `Output` (one per root directory) |

### Filter Logic

Filter groups combine via **AND**:

| Group | Methods | Internal Logic |
|-------|---------|----------------|
| Name inclusion | `nameContains()`, `nameRegex()`, `nameGlob()` | **OR** — at least one must match |
| Name exclusion | `notNameContains()`, `notNameRegex()`, `notNameGlob()` | **OR** — any match excludes the entry |
| Path inclusion | `pathContains()`, `pathRegex()`, `pathGlob()` | **OR** — at least one must match |
| Path exclusion | `notPathContains()`, `notPathRegex()`, `notPathGlob()` | **OR** — any match excludes the entry |
| Depth | `depth()` | **OR** — entry depth must be in the list |
| VCS ignore | `ignoreVCS(true)` | AND with above |
| Dot files ignore | `ignoreDotFiles(true)` | AND with above |

This matches the behavior of [Symfony Finder](https://symfony.com/doc/current/components/finder.html).

---

## `Mode` Constants

`Inilim\WinDirFinder\Mode` is a bitmask that defines finder behavior.

| Constant | Bit | Meaning |
|----------|-----|---------|
| `FILES_AND_DIRS` | `1 << 0` | Search files and directories |
| `ONLY_FILES` | `1 << 1` | Files only |
| `ONLY_DIRS` | `1 << 2` | Directories only |
| `IGNORE_DOT_FILES` | `1 << 3` | Ignore hidden |
| `REVERSE_SORTING` | `1 << 4` | Reverse sorting |
| `IGNORE_VCS_FILES` | `1 << 5` | Ignore VCS |
| `SORT` | `1 << 6` | Sorting enabled |

---

## `PrepareMode` Constants

`Inilim\WinDirFinder\PrepareMode` - internal phases of parsing the `dir` output.

| Constant | Meaning |
|----------|---------|
| `FIRST` | Initial normalization |
| `CREATE_TAGS` | Insertion of `<dir>`, `<e>`, `<n>`, etc. |
| `LAST_INFORMATION` | Extraction of trailing summary lines |
| `TOTAL_FILES` / `TOTAL_DIRS` / `TOTAL_ENTRIES` | Aggregates cache |

---

## Limitations

- **Windows only.** On other OSes `yieldOutputs()` throws `InvalidArgumentException`.
- Requires the `dir` command to be available in `PATH`.
- Requires the process to run under an account with read access to the target directories.
- File/directory names with leading spaces are **preserved as-is** - the library does not trim them.

---

## Testing

```bash
composer tests
composer stan
```

---

## License

MIT. See [LICENSE](LICENSE).