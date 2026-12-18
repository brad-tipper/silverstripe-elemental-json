> **Beta:** this repo is considered beta and should not be used in production.

# silverstripe-elemental-json

Configure a page's Elemental blocks from JSON or YAML files committed with the code, alongside pages that are edited in the CMS as normal.

- You list the content folders in config. A file's **path inside its folder is the page's slug**, below that folder's `holder` page; nested folders are nested pages.
- Blocks are **created and updated on `dev/build`** (every deploy runs it), or with `sake tasks:elemental-json-sync`.
- A matched page shows a notice in the CMS and its **block editor is hidden**. The file owns the whole block area.
- Assets are **only committed files** (beside the page file, or in the shared assets folder), imported into a read-only `Managed` folder in the media library.
- **Form submissions are never deleted by a sync.**
- `sake tasks:elemental-json-export` writes an existing CMS site out as these files (and copies its images), and the first sync **adopts** the existing blocks in place rather than recreating them.

## Collections (required)

Nothing syncs until the project lists its folders:

```yaml
BradTipper\ElementalJson\ElementalJson:
  collections:
    pages:  {dir: pages}                                        # app/content/pages  -> /
    guides: {dir: guides, holder: help/guides, class: GuidePage}  # app/content/guides -> /help/guides/...
```

| Key | Default | |
| --- | --- | --- |
| `dir` | the collection name | folder under `content_dir` |
| `holder` | top of the site | slug of the page the files hang off |
| `class` | `page_class` | class for files that do not set `class:` |

Missing parent pages are created when a file has `create: true`. A folder can share `app/content` with [silverstripe-dataobject-json](https://github.com/brad-tipper/silverstripe-dataobject-json): give each module its own folders.

## Layout

```text
app/content/
  pages/
    index.yml            -> /            (slug "home")
    about.yml            -> /about
    about/
      portrait.jpg       referenced from about.yml as @portrait.jpg
      team.yml           -> /about/team
  guides/
    index.yml            -> /help/guides
    billing.json         -> /help/guides/billing
  assets/                any structure you like, for shared files
    icons/arrow.svg      referenced from any file as @icons/arrow.svg
```

`.json`, `.yml` and `.yaml` all work, with the same schema.

## A page file

```yaml
# app/content/pages/help/billing.yml
title: Billing help            # page fields: title, menu_title, meta_description, show_in_menus, show_in_search
create: true                   # create the page (and missing parents) if it does not exist; otherwise the sync errors
slug: help/billing             # optional; defaults to the file path
class: Page                    # optional page class used when creating
blocks:
  - id: hero                   # required, unique in the file: how re-syncs find (and update in place) this block
    type: hero                 # class name, configured alias, or derived alias (HeroBlock => hero)
    title: Billing, sorted
    lead: How trials and renewals work.
    hero_variant: split        # db fields: snake_case, camelCase or the field name
    media: '@images/billing.png'   # has_one to a file: a committed asset
    buttons:                   # has_many: a list; items are matched by `name` if they have one, else by position
      - {text: Start trial, url: /signup, variant: primary}
  - id: faq
    type: faq
    items:
      - {question: Do I get a trial?, answer: '14 days.'}
```

Anything that is not a field or relation on the block is an error that names the file and path.

## Forms (Elemental UserForms)

With `dnadesign/silverstripe-elemental-userforms` a form block can be configured too. **List `fields` before `email_recipients`.**

```yaml
  - id: contact
    type: form
    title: Contact us
    submit_button_text: Send
    on_complete_message: Thanks, we will reply soon.
    fields:
      - {type: text, name: name, title: Name, required: true}
      - {type: email, name: email, title: Email, required: true}
      - {type: dropdown, name: topic, title: Topic, options: [{title: General, value: general}, {title: Bug, value: bug}]}
      - {type: text, name: message, title: Message, rows: 5}
    email_recipients:
      - {email_address: support@example.com, email_subject: New enquiry, email_from: no-reply@example.com}
      - {send_email_to_field: email, email_subject: We got your message, email_from: support@example.com}   # copy to the submitter
```

Submissions are protected:

- Fields are matched by `name`, never recreated when unchanged, so their identity (and conditional logic) is stable. A submission stores its own copy of each name, title and value, so removing or renaming a field later does not change old submissions.
- `Submissions` can not be set from a file.
- A sync **refuses to remove or change the type of a block that has submissions**. That page fails with an error, nothing about it changes, and other pages still sync. Keep the block in the file, or export and delete the submissions in the CMS first.
- The block editor is hidden on managed pages, so the page gets a **Form submissions** tab (view, CSV export, delete) listing the submissions of every form block on it.

## Assets

Only committed files, referenced as `@path`:

- the path is looked up in the folder named after the page file first (`about.yml` -> `about/`), then in `content_dir/assets`. A ref that matches both is an error;
- they are imported into the media library under `asset_folder` (`Managed/pages/about/portrait.jpg`, `Managed/icons/arrow.svg`), published, and **read-only** in the CMS while the committed file exists;
- a file is matched by its path and only replaced when its content changes, so re-syncs never duplicate;
- once a file is removed from the repository, its imported copy stays and can be deleted in the CMS;
- a missing file, or a path outside those folders, is an error.

## Rich text (HTML fields)

`HTMLText` and `HTMLVarchar` fields take HTML. Write it with portable references; the sync turns them into the same shortcodes the CMS editor writes, so images, file tracking and links work as usual:

```yaml
    content: |-
      <h2>Your dashboard</h2>
      <p><img src="@dashboard.png" alt="The dashboard" width="600"></p>
      <p><a href="@help/guide.pdf">Download the guide</a> or read about <a href="page:help/billing#refunds">refunds</a>.</p>
```

| You write | Stored as |
| --- | --- |
| `<img src="@path">` | `[image src="..." id="..." width="..." height="..." ...]` |
| `<a href="@path">` | `<a href="[file_link,id=...]">` |
| `<a href="page:slug#anchor">` | `<a href="[sitetree_link,id=...]#anchor">` |

- `alt`, `class`, `title` and other attributes are kept. Give one of `width` or `height` and the other follows the image's shape; give neither to use its own size. Without a `class`, the editor's default is used.
- `page:` takes a full slug (`page:home` for the home page). It may point at a page another file creates. A link to a page that does not exist is an error.
- Ordinary URLs are left alone. Don't write shortcodes with IDs by hand: IDs differ between environments.
- The HTML is otherwise stored as written. The CMS editor's tag clean-up does not run on it, and Markdown is not supported.
- The export converts shortcodes back to these references.

## What happens in the CMS

On a page that has a file, the block editor is replaced by a notice that names the file. The title, and any page setting the file sets (menu title, meta description, visibility), are read-only; the rest stay editable. If the file is deleted, the page is released: its blocks stay as they were and it becomes editable again.

## Running it

```bash
sake db:build                                  # syncs after the build (errors throw in dev, are logged in live)
sake tasks:elemental-json-sync --dry-run
sake tasks:elemental-json-sync --page=help/billing --force
```

An invalid file in live is logged and that page keeps its current content, so a typo cannot break a deploy.

## Settings (`_config/elemental-json.yml`)

| Key | Default | |
| --- | --- | --- |
| `collections` | `{}` | see above |
| `content_dir` | `app/content` | folder holding the collection folders and `assets/` |
| `asset_folder` | `Managed` | media library folder for imported assets |
| `page_class` | `Page` | class for pages a file creates |
| `publish` | `true` | publish pages (and blocks) after syncing, if the page is already published or new |
| `types` | `{}` | extra block aliases, `alias: Class` |
