# Arc UI kit: instructions for the AI

Arc is a small, minimalist set of React components: black and white, plus five colors that mean something. You are building a web app with it. Read this whole file first and follow it exactly. Do not use any other UI library or icon library.

This file may be called ARC.md, arc-kit.md or arc-guide.md. **arc-kit.md** (the one saved as ARC.md) is this guide plus the code of every file. The code starts after the line "## Source code", where a list gives the line of each file, so you can jump to it. **arc-guide.md** is only this guide, with no code: if that is all you have, ask the user for arc-kit.md, or to paste the code of the components you need.

Contents: Step 0 (ask) · Setup · Rules · Which component for what · Icons · Recipes · How to use each component (one heading per component, with the files to copy) · Before you say you are done · Source code (only in arc-kit.md).

## Step 0. Ask before you write any code
1. If you can read the project, check first. A package.json with Next.js and Tailwind v4 (a CSS file with `@import "tailwindcss"`) means Tailwind: do not ask, say that you will use it.
2. If the user told you to ask first, ask even when you can see Tailwind. Otherwise, when you cannot tell, ask the user ONE question and wait for the answer: **"Will you use Tailwind or plain CSS?"** If they do not know, pick Tailwind and say so.
- **Tailwind**: do the Setup below.
- **Plain CSS**: do not install Tailwind. Save `arc.css` in the project and link it in the page head. It is a separate file from the Arc docs (page "Use with AI"): if you do not have it, ask the user to download it. It already has every class the components use. Write plain HTML, or React with no Tailwind setup. Copy the markup and class names from the component source in arc-kit.md as they are. Ignore `@theme` and `@apply` in globals.css.

## Setup (Tailwind)
1. New project: `npx create-next-app@latest my-app`, answer yes to Tailwind and to the App Router, keep the `@/*` import alias. Existing project: it needs Next.js and **Tailwind v4**.
2. Tailwind v4 has **no tailwind.config.js**. Never create one. Never write `@tailwind base`. The CSS file starts with `@import "tailwindcss";`.
3. Replace the contents of `app/globals.css` with the `app/globals.css` block from arc-kit.md. It already starts with the Tailwind import. It holds the colors (tokens) and the CSS rules the components need.
4. Copy each component you use into `components/`, as it is. Do not rewrite or "improve" them. Each component below says which files to copy. If you copy Header, Login, ConnectionPill or SubmitButton, also copy `lib/connection.js` and `app/ping/route.js`.
5. Check that `jsconfig.json` or `tsconfig.json` has `"paths": { "@/*": ["./*"] }`. The files are `.jsx`. In a TypeScript project keep them as `.jsx` (allowJs is on by default).
6. Run `npm run dev` and check the page. If you can run commands, run `npm run build` at the end and fix every error.

## Rules
- Use these components before you write your own. Do not invent props, variants or components that are not listed here. If something is missing, build it from the listed ones and tell the user.
- Style: simple and minimalist. Black and white do most of the work: white page, black text, gray borders. Few elements, little decoration, plenty of space.
- Colors: ONLY black, white, gray, plus five accents: **violet, green, blue, orange, red** (Tailwind shades). Never teal, pink, yellow or any other hue. Accents carry meaning: red = error or delete, green = success, orange = warning, blue = information or the main action, violet = a category or highlight. Never use color as decoration. At most one solid colored button per screen.
- Flat: no gradients, no shadows, no blur, no big rounded corners (rounded-md or rounded-lg).
- Phone first. Design at 360px: no horizontal scroll, 16px side space, every tap target at least 44px tall. Text in fields is 16px on phones.
- Accessible: every input has a visible label, icon-only buttons have an `aria-label`, text passes WCAG AA contrast, the focus ring stays visible.
- Page layout: `Layout` for the frame, `Container` to limit width, `Grid` and `Flex` for arranging things. Do not write your own page frame.
- Buttons that need the network get the attribute `data-requires-online`. They turn off by themselves when the app is offline (the Header already shows the Online pill).
- Use the props, not extra classes, to change a component: `<Button color="red">`, not `<Button className="bg-red-500">`.
- UI text: plain English, short, sentence case. Say what happened and what to do next ("Order O-9999 not found. Scan again"). No exclamation marks.
- Meaning of the variants (Banner, Chip, Toast): success = done or OK, error = failed or not found, warning = needs attention or "not yet", info = neutral news, violet = a category. For your own statuses, pick the variant by meaning and pass the label as children, for example Printing = info, Manual = violet, Appearance check = warning, Running = success, Finished = neutral: <Chip variant="success">Running</Chip>.
- Every token in globals.css belongs to the palette, including --color-scan (light blue), --color-badge (blue) and --color-running (the green for success text). Keep the whole file.
- An open Drawer or Modal counts as its own screen for the "one solid button" rule: its Save button may be solid even if the page behind has one.
- Inside a Drawer or Modal, the buttons that send a form go in the Form's `actions`, because they must be inside the form. The Drawer's and Modal's own `actions` are for buttons that do not send a form.
- Form `action` is a function that gets the form data: `async (data) => { const order = data.get("order"); ... }`. The form clears itself when it finishes. SubmitButton also turns off while the app is offline: for a save that stays on the device, use `<Button type="submit" color="blue">` instead.
- When a search changes, set the page back to 1. Pagination also keeps the page inside the range.
- A link in the Header nav or in a Sidebar to a page that does not exist is a 404. Create the page (even an empty one) or leave the link out.
- Header shows the user as an initials badge, and the full name only in its tooltip and label. To show the name in the bar, put it in the subtitle, for example subtitle="Juan Malupa".
- Header Logout sends a POST form to logoutAction (default /logout). Give it a server action, or a route that accepts POST (see the recipe "Login and logout"). A plain page does not accept POST.
- This file is long. Read the guide part first (up to "## Source code"), then jump to the line numbers listed under "Source code" to copy each file. If you can search the file, search for the heading, for example "### components/Layout.jsx". Do not type the code from memory. Copy it, with a script if you can.
- There is no List component. Plain ul, li, h1 and p are fine. Style a list with `divide-y divide-hairline`, or use one Card per item.
- On a phone, a list of records that each have a status is best as Cards. Use Table for 2 to 4 short columns (it scrolls inside itself).
- Header shows a ? button that goes to guideHref (default /guide, a page that probably does not exist in the user's app). Pass guideHref="/help" with their help page, or guideHref={null} to hide it. Header minimal still shows the Online pill and the ? button.
- ScanStep keeps working offline because it only types. If onScan needs the network, show a Banner warning when useOnline() (from lib/connection.js) is false, and catch errors in onScan to show an error Banner.
- Card stats take numbers and text (value can be "10:42"). A Card is not clickable: put a Button in action (it is full width on a phone and normal width from sm).
- Stepper is optional. Use it only when the screen has steps.
- Imports use the alias: `import Button from "@/components/Button"`.
- Components that use hooks are marked "needs use client" below. The copied file already has the `"use client"` line. Only your own file needs it when it holds state or passes functions to them (onChange, onClick, action).

## Which component for what
| You need | Use |
| --- | --- |
| Show a status word (Packed, Delayed) | Chip |
| Show how many (3 unread) | Badge |
| Result of an action, inside the page | Banner |
| Result of an action, floating, goes away | Toast (wrap the app in ToastProvider once) |
| Confirm a delete or a quick decision | Modal |
| Filters, a long form, details of a row | Drawer |
| A menu of actions on a button or row | Dropdown |
| Pick one of up to 5 options | Radio |
| Pick one of many options | Select |
| A setting that applies right away | Switch |
| A choice that waits for Save, or pick several | Checkbox |
| Text, one line / many lines | Input / Textarea |
| Keywords or emails as tags | TagInput |
| A date | DatePicker |
| A whole form with a Save button | Form + SubmitButton (from Form.jsx) |
| Find something in a list | Search, and EmptyState when nothing matches |
| A list of records with 2 to 4 short columns | Table, Pagination when long, EmptyState when empty |
| A list of records that each have a status, on a phone | One Card per record (inside a ul), Pagination when long, EmptyState when empty |
| One record as a row or card | Card |
| Data is loading | Skeleton (shape of the content) or Progress (a bar) |
| Steps of a process | Stepper |
| Where am I in the app | Breadcrumb |
| Switch between views on one page | Tabs |
| Hide long answers or details | Accordion |
| A person | Avatar |
| Page frame with header and menu | Layout + Header + Sidebar |
| Limit the width of content | Container |
| Columns / row or column of items | Grid / Flex |
| Barcode scanner input | ScanStep |
| Login (barcode ID, or email and password) | Login |
| Online / Offline status | ConnectionPill (the Header already has it) |

## Icons
There is no icon library. Draw icons as inline SVG, 20px, in the text color:

```jsx
<svg aria-hidden="true" viewBox="0 0 24 24" className="size-5" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
  <path d="M12 5v14M5 12h14" />
</svg>
```

Put these shapes inside the svg:

- plus: <path d="M12 5v14M5 12h14" />
- x: <path d="M6 6l12 12M18 6 6 18" />
- check: <path d="m4 12.5 5 5L20 7" />
- trash: <path d="M4 7h16M10 11v6M14 11v6M6 7l1 12h10l1-12M9 7V4h6v3" />
- pencil: <path d="M4 20h4L19 9l-4-4L4 16v4zM14 6l4 4" />
- search: <circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" />
- menu: <path d="M4 7h16M4 12h16M4 17h16" />
- bell: <path d="M6 9a6 6 0 0 1 12 0c0 6 2 7 2 7H4s2-1 2-7M10 20a2 2 0 0 0 4 0" />
- user: <path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 20a8 8 0 0 1 16 0" />
- home: <path d="M3 11 12 4l9 7M5 10v10h14V10" />
- list: <path d="M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01" />
- download: <path d="M12 4v11M7 11l5 5 5-5M5 20h14" />
- arrow-right: <path d="M5 12h14M13 6l6 6-6 6" />

For an icon on its own button, the button needs `aria-label` and a 44px size (`className="flex size-11 items-center justify-center"`).

## Recipes
### A list page (menu, search, cards, pages)
Copy: components/Layout.jsx, components/Button.jsx, components/Drawer.jsx, components/Modal.jsx, components/Header.jsx, components/BurgerMenu.jsx, components/Avatar.jsx, components/ConnectionPill.jsx, components/Sidebar.jsx, components/Flex.jsx, components/Search.jsx, components/Card.jsx, components/Chip.jsx, components/EmptyState.jsx, components/Pagination.jsx, lib/connection.js, app/ping/route.js. Copy only what the page uses.

```jsx
// app/(app)/layout.js  (path comes from usePathname() in a small client file)
<Layout header={<Header variant="minimal" title="Warehouse" wide />} sidebar={<Sidebar active={path} sections={sections} />} contained>
  {children}
</Layout>

// app/(app)/orders/page.js  (a client file: it holds the search and the page number)
<h1 className="mb-4 text-xl font-semibold">Orders</h1>
<Flex direction="stack" justify="between" gap={2} className="mb-4">
  <Search label="Search orders" value={q} onChange={(text) => { setQ(text); setPage(1); }} className="sm:w-72" />
  <Button color="blue">New order</Button>
</Flex>
<p role="status" className="mb-2 text-sm text-ink-2">{matches.length} orders</p>
{shown.length === 0 ? (
  <EmptyState title="No orders match" description="Try another word." />
) : (
  <ul className="flex flex-col gap-2">
    {shown.map((o) => (
      <li key={o.id}>
        <Card name={"Order " + o.id} chips={<Chip variant="success">Packed</Chip>} stats={[{ label: "Items", value: o.items }, { label: "Packed at", value: o.time }]} />
      </li>
    ))}
  </ul>
)}
<div className="mt-4"><Pagination page={page} pageCount={pageCount} onChange={setPage} /></div>
// Use a Table instead of Cards only for 2 to 4 short columns: <Table caption="Orders" columns={columns} rows={rows} empty={<EmptyState title="No orders" />} />
// matches = the rows that fit the search, shown = the slice for this page, pageCount = Math.ceil(matches.length / 10). Go back to page 1 when the search changes.
```

### A form in a side panel (Drawer)
Copy: components/Drawer.jsx, components/Modal.jsx, components/Form.jsx, components/Banner.jsx, components/Button.jsx, components/Input.jsx, components/Select.jsx, components/Checkbox.jsx, components/Toast.jsx. Copy only what the page uses.

```jsx
// a client file. open and the list live in state. useToast comes from Toast.jsx (wrap the app in ToastProvider once).
<Button color="blue" onClick={() => setOpen(true)}>New order</Button>
<Drawer open={open} onClose={() => setOpen(false)} title="New order">
  <Form
    action={async (data) => { addOrder(data.get("order")); setOpen(false); toast("Order saved"); }}
    actions={<><Button type="button" onClick={() => setOpen(false)}>Cancel</Button><SubmitButton>Save order</SubmitButton></>}
  >
    <Input label="Order number" name="order" required />
    <Select label="Production line" name="line">
      <option value="1">Line 1</option>
    </Select>
    <Checkbox name="print" label="Print the label" defaultChecked />
  </Form>
</Drawer>
// The buttons that send the form go in the Form's actions, because they must be inside the form. Do not use the Drawer's actions for them.
```

### Login and logout
Copy: components/Login.jsx, components/Banner.jsx, components/ConnectionPill.jsx, components/Form.jsx, components/Button.jsx, components/Header.jsx, components/BurgerMenu.jsx, components/Avatar.jsx, lib/connection.js, app/ping/route.js. Copy only what the page uses.

```jsx
// app/login/page.js  (a client file)
"use client";
import { useRouter } from "next/navigation";
export default function LoginPage() {
  const router = useRouter();
  const [error, setError] = useState("");
  async function login(data) {
    const res = await fetch("/api/login", { method: "POST", body: data }); // your own route
    if (!res.ok) return setError("Employee ID not found. Scan your ID again");
    router.push("/");
  }
  return <Login title="Tube Pump" subtitle="Scan your employee ID" action={login} error={error} />;
}

// app/logout/route.js  (a route that accepts POST: the Header Logout button sends one)
import { NextResponse } from "next/server";
export function POST(request) {
  const res = NextResponse.redirect(new URL("/login", request.url), 303);
  res.cookies.delete("session"); // whatever cookie your login sets
  return res;
}
// <Header title="Tube Pump" user="Juan Malupa" nav={...} logoutAction="/logout" guideHref={null} />
```

### A form page
Copy: components/Container.jsx, components/Form.jsx, components/Banner.jsx, components/Button.jsx, components/Input.jsx, components/Select.jsx, components/Checkbox.jsx, components/Toast.jsx. Copy only what the page uses.

```jsx
<Container size="sm" as="main" className="py-8">
  <h1 className="mb-6 text-xl font-semibold">New order</h1>
  <Form
    action={save}
    error={error}
    actions={<><Button type="reset">Clear</Button><SubmitButton>Save order</SubmitButton></>}
  >
    <Input label="Order number" name="order" required />
    <Select label="Production line" name="line" placeholder="Choose a line">
      <option value="1">Line 1</option>
    </Select>
    <Checkbox name="print" label="Print the label" defaultChecked />
  </Form>
</Container>
// after a successful save: toast("Order saved")   (useToast from Toast.jsx)
```

### A scan screen (no sidebar)
Copy: components/Layout.jsx, components/Button.jsx, components/Drawer.jsx, components/Modal.jsx, components/Header.jsx, components/BurgerMenu.jsx, components/Avatar.jsx, components/ConnectionPill.jsx, components/Container.jsx, components/Stepper.jsx, components/ScanStep.jsx, components/Banner.jsx, lib/connection.js, app/ping/route.js. Copy only what the page uses.

```jsx
<Layout header={<Header variant="minimal" title="Packing" />}>
  <Container size="sm" className="flex flex-col gap-4">
    {/* Stepper only when the screen has steps */}
    <Stepper current={1} steps={[{ label: "Scan order" }, { label: "Pack" }, { label: "Done" }]} />
    <ScanStep step={1} label="Scan order barcode" onScan={handleScan} />
    {error && <Banner variant="error">{error}</Banner>}
    {done && <Banner variant="success">Order {done} scanned</Banner>}
  </Container>
</Layout>
```

## How to use each component

### Accordion
Sections that open and close, built on native <details> (no JS). items: [{ title (plain text, unique), content (text or elements), defaultOpen? }]. single: opening one closes the others. For answers and details, not main content.
Copy: components/Accordion.jsx

```jsx
<Accordion single items={[{ title: "What if I am offline?", content: "The buttons turn off." }, { title: "Who can delete?", content: "A supervisor.", defaultOpen: true }]} />
```

### Avatar
Round picture or initials of a person. name required (full name; "Juan Malupa" -> JM; also the accessible name). src shows a photo instead. size: sm | md (default) | lg. color for initials: blue (default) | black | red | green | orange | violet. Also exports initials(name), which the Header uses, so copy this file with Header.
Copy: components/Avatar.jsx

```jsx
<Avatar name="Juan Malupa" /><Avatar name="Ana Reyes" size="lg" color="violet" />
```

### Badge
Small solid number or dot for "how many" (use Chip for a status word). count (0 shows nothing, > max shows 99+), dot, showZero, label (screen reader text, always set for a dot), color: red (default) | black | green | orange | violet | blue, corner (pins to top right; the parent needs class "relative").
Copy: components/Badge.jsx

```jsx
<button aria-label="Notifications, 3 unread" className="relative flex size-11 items-center justify-center">  <BellIcon />  <Badge count={3} corner /></button>
```

### Banner
Result of an action. variant: success | error | warning | info | violet.
Copy: components/Banner.jsx

```jsx
<Banner variant="error">Order O-9999 not found. Scan again</Banner>
```

### Breadcrumb
Path to the current page. items: [{ label, href? }] first to last; the last item is the current page and has no href. Wraps instead of scrolling sideways. Uses next/link. Put it above the page title; skip it on one-level pages.
Copy: components/Breadcrumb.jsx

```jsx
<Breadcrumb items={[{ label: "Home", href: "/" }, { label: "Orders", href: "/orders" }, { label: "O-2041" }]} />
```

### BurgerMenu
Button + dropdown panel. Children are the menu content (links, buttons). Client component.
Copy: components/BurgerMenu.jsx. needs "use client" (already inside: BurgerMenu)

```jsx
<BurgerMenu label="Open menu" align="right">
  <a className="btn" href="/orders">Orders</a>
</BurgerMenu>
```

### Button
size: xs | lg. color: black | red | green | orange | violet | blue (leave out for the outline button). One solid button per screen.
Copy: components/Button.jsx

```jsx
<Button color="blue">Save changes</Button>
<Button size="lg" data-requires-online>Submit scan</Button>
```

### Card
A row for one item: name, chips, number stats, and an action. stats: [{ label, value (a number, or text such as a time), unit? }]. Not clickable: put a Button in action.
Copy: components/Card.jsx

```jsx
<Card
  name="Order O-2041"
  chips={<Chip variant="success" />}
  stats={[{ label: "Items", value: 1200, unit: "pcs" }]}
  action={<Button size="xs">Open</Button>}
/>
```

### Checkbox
Native checkbox with label (required), hint, error. 44px row. Several related ones go in a <fieldset> with a <legend>. Other props (name, checked, defaultChecked, onChange, required, disabled) go to the input. Radio reuses it, so copy both when you use Radio.
Copy: components/Checkbox.jsx

```jsx
<Checkbox name="notify" label="Notify me when packed" hint="By email" />
```

### Chip
Small status label. variant: neutral | info | success | warning | error | violet. Children replace the default label.
Copy: components/Chip.jsx

```jsx
<Chip variant="warning">Delayed</Chip>
```

### ConnectionPill
Shows Online/Offline and disables every [data-requires-online] element while offline. Mount it once (the Header already does). Needs app/ping/route.js and lib/connection.js.
Copy: components/ConnectionPill.jsx. also lib/connection.js and app/ping/route.js. needs "use client" (already inside: ConnectionPill)

```jsx
<ConnectionPill />
```

### Container
Centers page content with a gutter (16px phone, 24px sm, 32px lg). size: sm | md | lg | xl (default) | 2xl | full. as: element name.
Copy: components/Container.jsx

```jsx
<Container as="main" size="lg">...</Container>
```

### DatePicker
Date field using the native browser date input (best on phones). Same props as Input (label required, hint, error, className, value/defaultValue, onChange(e) with e.target.value, min, max). Value format "YYYY-MM-DD". Needs Input.jsx too. For a range use two pickers limiting each other with min/max. Use Input type="time" or "datetime-local" for times.
Copy: components/DatePicker.jsx, components/Input.jsx

```jsx
<DatePicker label="Delivery date" name="delivery" min="2026-11-01" />
```

### DayPager
One day at a time with previous/next. days: [{ date: "YYYY-MM-DD", content }], oldest first. Pass today from the server. Client component.
Copy: components/DayPager.jsx, components/Button.jsx. needs "use client" (already inside: DayPager)

```jsx
<DayPager today="2026-11-11" days={[{ date: "2026-11-10", content: <p>Yesterday</p> }, { date: "2026-11-11", content: <p>Today</p> }]} />
```

### Drawer
Panel that slides in from an edge (filters, a form, row details). It is Modal stuck to an edge, so copy Modal.jsx too and use the same props: open, onClose, title (required), actions, children; plus side: right (default) | left | bottom. Client component. Use Modal for quick decisions like confirm-delete.
Copy: components/Drawer.jsx, components/Modal.jsx. needs "use client" (already inside: Modal)

```jsx
const [open, setOpen] = useState(false);<Button onClick={() => setOpen(true)}>Filters</Button><Drawer open={open} onClose={() => setOpen(false)} title="Filters" actions={<Button color="blue" onClick={() => setOpen(false)}>Apply</Button>}>  ...</Drawer>
```

### Dropdown
Button that opens a list of actions (built on BurgerMenu, so copy both files). label, align: left | right (use right near the right screen edge), iconOnly (three dots; label becomes the aria-label). items: [{ label, href? | onClick?, color?: "red" }, "divider"]. onClick items need a "use client" file.
Copy: components/Dropdown.jsx, components/BurgerMenu.jsx. needs "use client" (already inside: BurgerMenu)

```jsx
<Dropdown  label="Actions"  items={[    { label: "Edit", href: "/orders/2041/edit" },    "divider",    { label: "Delete", onClick: remove, color: "red" },  ]}/>
```

### EmptyState
What to show when a list/table/search has nothing. title required (say what is missing), description (one sentence), action (usually one Button), icon (own svg or false), as (heading element, default h2). For a Table pass it as the empty prop. Say what to do next; for an empty search offer to clear filters.
Copy: components/EmptyState.jsx

```jsx
{orders.length === 0 ? <EmptyState title="No orders yet" description="Scan your first order." action={<Button color="blue">Scan an order</Button>} /> : <OrderList />}<Table columns={columns} rows={rows} empty={<EmptyState icon={false} title="No orders" />} />
```

### Flex
Row/column layout. direction: row | col | stack (column on phones, row from sm). align: start | center | end | stretch. justify: start | center | end | between. wrap, gap: 2 | 4 | 6.
Copy: components/Flex.jsx

```jsx
<Flex justify="between" align="center">
  <h1>Orders</h1>
  <Button>New order</Button>
</Flex>
```

### Form
Form layout: fields stacked 16px apart, error (message for the whole form, shows a red Banner on top), actions (buttons; on phones they stack with the LAST on top, so put the main one last). Other props (action, onSubmit) go to the form. Also exports SubmitButton (turns off and shows pendingLabel while the action runs and while offline). Errors about ONE field go on that field with its error prop. Client component. Needs Banner.jsx and Button.jsx.
Copy: components/Form.jsx, components/Banner.jsx, components/Button.jsx. needs "use client" (already inside: Form)

```jsx
<Form action={save} error={error} actions={<><Button type="reset">Clear</Button><SubmitButton>Save order</SubmitButton></>}>  <Input label="Order number" name="order" required />  <Select label="Production line" name="line">...</Select></Form>
```

### Grid
Equal columns that shrink on phones. cols: 1 | 2 | 3 | 4. gap: 2 | 4 | 6. For a wide item put className="sm:col-span-2" on the child.
Copy: components/Grid.jsx

```jsx
<Grid cols={3}>
  <Card name="A" />
  <Card name="B" />
</Grid>
```

### Header
Top bar. Default = top row: title (left), Online pill, user badge, Logout (a word, not an icon) and ? (right); the nav links sit on a row below it, always in view (no Menu button). Leave nav out when a Sidebar (Layout) has the menu. variant: default | tabs | minimal | burger | account. Props: title, subtitle, user, nav [[label, href]], active (href), logoutAction. Includes the ConnectionPill (the Online pill) and a ? button (guideHref, default /guide; pass null to hide it). wide: use the 1280px frame (pair with Layout contained).
Copy: components/Header.jsx, components/BurgerMenu.jsx, components/Avatar.jsx, components/ConnectionPill.jsx. also lib/connection.js and app/ping/route.js. needs "use client" (already inside: BurgerMenu, ConnectionPill)

```jsx
<Header variant="account" title="Warehouse" user="Juan Dela Cruz" nav={[["Orders", "/orders"], ["Scan", "/scan"]]} active="/orders" />
```

### Input
Single-line text field with label (required), hint, error. type: text | email | password | number | tel | search. Other props (name, value, defaultValue, onChange, placeholder, required, disabled, inputMode, autoComplete) go to the input. Text is 16px on phones on purpose (iOS zoom). Needs the .input CSS. Textarea reuses it.
Copy: components/Input.jsx

```jsx
<Input label="Order number" name="order" placeholder="O-2041" hint="Printed under the barcode" /><Input label="Email" type="email" autoComplete="email" error="Enter a valid email" />
```

### Layout
App page frame: header on top, sidebar on the left, page in the middle. Props: header (usually <Header />), contained (stop at 1280px and center on wide screens; pair with Header wide), sidebar (usually <Sidebar />, omit for header-only pages), menuLabel, children. From lg the sidebar sits beside the page; on phones it hides behind a Menu button and opens as a Drawer that closes when a link is tapped. Has a Skip-to-content link and a main landmark. Put it ONCE in a shared layout file (app/(app)/layout.js). Client component. Needs Button, Modal and Drawer.
Copy: components/Layout.jsx, components/Button.jsx, components/Drawer.jsx, components/Modal.jsx. needs "use client" (already inside: Layout, Modal)

```jsx
<Layout header={<Header variant="minimal" title="Warehouse" />} sidebar={<Sidebar active="/orders" sections={sections} />}>  {children}</Layout>
```

### Login
Full-screen login. method="id" (default) = barcode ID: logo, title (required), subtitle, one field to scan or type the ID (a scanner presses Enter, which sends the form; focused on load), full-width black Login button (off until something is typed, "Signing in..." while action runs), footer line, Online pill bottom-right. method="password" = Email + Password with a show-password eye button (action gets data.get("email") and data.get("password"); forgotHref adds a Forgot password? link; passwordLabel). Props: logo (node), title, subtitle, method, label ("Employee ID" or "Email"), placeholder, hint, footer, name ("id"), action (function/server action getting FormData: data.get("id")), error (red Banner for a failed login; say what to do next), card (bordered box), autoFocus, showConnection. Client component. Input.jsx is not needed (it uses the .input CSS). Needs Banner, Button, Form, ConnectionPill (+ lib/connection.js and app/ping/route.js) and the .input CSS. For email + password use Form with Input instead.
Copy: components/Login.jsx, components/Banner.jsx, components/ConnectionPill.jsx, components/Form.jsx, components/Button.jsx. also lib/connection.js and app/ping/route.js. needs "use client" (already inside: Login, ConnectionPill, Form)

```jsx
<Login logo={<img src="/logo.svg" alt="" className="h-14" />} title="Warehouse" subtitle="Packing & scanning" action={login} error={error} />
```

### Modal
Dialog on top of the page. Controlled: you own open. onClose runs on the X, Escape, or a click outside. title is required. actions = footer buttons. size: sm | lg. Client component (use it from a file with "use client").
Copy: components/Modal.jsx. needs "use client" (already inside: Modal)

```jsx
const [open, setOpen] = useState(false);
<Button onClick={() => setOpen(true)}>Delete</Button>
<Modal open={open} onClose={() => setOpen(false)} title="Delete order O-2041?"
  actions={<><Button onClick={() => setOpen(false)}>Cancel</Button><Button color="red">Delete</Button></>}>
  This cannot be undone.
</Modal>
```

### Pagination
Previous/Next and page numbers for a long list. page (starts at 1), pageCount. Use onChange(page) with state (needs a "use client" file), or hrefFor(page) => string to make real links (works in server components, the URL holds the page). Shows "Page 2 of 10" on phones, numbers from sm. Nothing renders when pageCount <= 1. Uses the Button CSS.
Copy: components/Pagination.jsx

```jsx
const [page, setPage] = useState(1);<Table columns={columns} rows={rows.slice((page - 1) * 10, page * 10)} /><Pagination page={page} pageCount={Math.ceil(rows.length / 10)} onChange={setPage} />// server: <Pagination page={page} pageCount={pageCount} hrefFor={(p) => `?page=${p}`} />
```

### Progress
Progress bar. value 0-100 (leave out for indeterminate). label is required. showLabel prints it with the percentage. color: red | green | orange | violet | blue. size: sm | lg.
Copy: components/Progress.jsx

```jsx
<Progress value={60} label="Scanning tubes" showLabel color="blue" />
```

### Radio
Pick exactly one of a few options (more than ~5: use Select). legend and name required. options: [{ value, label, hint?, disabled? }]. Uncontrolled: defaultValue. Controlled: value + onChange(e) with e.target.value. error: message under the group. Needs Checkbox.jsx too.
Copy: components/Radio.jsx, components/Checkbox.jsx

```jsx
<Radio  legend="Production line"  name="line"  defaultValue="2"  options={[{ value: "1", label: "Line 1" }, { value: "2", label: "Line 2" }]}/>
```

### ScanStep
Barcode input that submits on Enter (scanners type then press Enter), clears, and refocuses. onScan(value) can be async. It works offline (it only types): if onScan needs the network, show a Banner when useOnline() is false. Client component, so pass a server action or a client function.
Copy: components/ScanStep.jsx. needs "use client" (already inside: ScanStep)

```jsx
<ScanStep step={1} label="Scan order barcode" onScan={async (code) => { await save(code); }} />
```

### Search
Search field with magnifier and clear button. label (hidden from view, read by screen readers; say what is searched), placeholder, name (default "q"). Client: onSearch(text) on Enter/clear, onChange(text) per keystroke, value to control it. Server: action="/orders" makes a plain GET form that sends ?q=. Needs the .input CSS. Say how many results in a role="status" line.
Copy: components/Search.jsx. needs "use client" (already inside: Search)

```jsx
<Search label="Search orders" value={q} onChange={setQ} /><Search action="/orders" label="Search orders" defaultValue={q} />
```

### Select
Native select with label, hint, error, placeholder. Children are <option>s. label is required.
Copy: components/Select.jsx

```jsx
<Select label="Production line" name="line" placeholder="Choose a line">
  <option value="1">Line 1</option>
</Select>
```

### Sidebar
Vertical list of links. sections: [{ title?, items: [{ label, href, icon? (svg size-5), badge? (e.g. <Badge count={3} />) }] }], active (href of the current page, from usePathname()), label (nav name, default Sidebar). Keep to ~5-8 links. Uses next/link. Goes in the sidebar slot of Layout.
Copy: components/Sidebar.jsx

```jsx
<Sidebar active="/orders" sections={[{ items: [{ label: "Home", href: "/" }, { label: "Orders", href: "/orders", badge: <Badge count={4} label="open orders" /> }] }]} />
```

### Skeleton
Gray placeholder where content will appear, so the page does not jump. className sizes it (h-24 w-full). lines={3} draws text bars, circle for an avatar. label = hidden "Loading..." for screen readers: set it once per loading area (or put role="status" + an sr-only message on a wrapper), never on every piece.
Copy: components/Skeleton.jsx

```jsx
{loading ? <Skeleton label="Loading orders" lines={4} /> : <OrderList />}<Skeleton circle className="size-9" />
```

### Stepper
Shows which step of a process you are on. steps: [{ label (unique), hint? }]. current: the step you are on, starting at 1 (past the last = all done). Vertical on phones, a row from sm. Only shows progress: keep current in state and add your own Back/Next buttons.
Copy: components/Stepper.jsx

```jsx
<Stepper current={2} steps={[{ label: "Scan" }, { label: "Count" }, { label: "Pack" }]} />
```

### Switch
On/off setting that applies right away (use Checkbox when it waits for a Save button). Native checkbox with role="switch". label required, hint optional. Other props (name, checked, defaultChecked, onChange, disabled) go to the input. Needs the .switch CSS.
Copy: components/Switch.jsx

```jsx
<Switch label="Sound on scan" defaultChecked /><Switch label="Sound" checked={sound} onChange={(e) => setSound(e.target.checked)} />
```

### Table
Table that scrolls inside itself. columns: [{ key, label, numeric? }]. rows: objects by key. Cells can be nodes like <Chip />. caption is for screen readers. Column wrap: true lets long text break onto lines. empty: node shown when there are no rows.
Copy: components/Table.jsx

```jsx
<Table caption="Orders" columns={[{ key: "id", label: "Order" }, { key: "qty", label: "Qty", numeric: true }]} rows={[{ id: "O-2041", qty: 1200 }]} />
```

### Tabs
Pill tabs with keyboard support. tabs: [{ label, count?, content }]. label names the tab list. Client component.
Copy: components/Tabs.jsx. needs "use client" (already inside: Tabs)

```jsx
<Tabs label="Orders" tabs={[{ label: "Open", count: 4, content: <p>...</p> }, { label: "Done", content: <p>...</p> }]} />
```

### TagInput
Type words, each becomes a tag. Enter or comma adds, Backspace on empty removes the last, X removes one, duplicates ignored, text left in the field is added on blur. label required. Uncontrolled: defaultValue={["a"]}. Controlled: value + onChange(tags). name = one hidden field per tag (read with formData.getAll). hint, error, placeholder. Client component. Tags are Chips: needs the .chip CSS.
Copy: components/TagInput.jsx. needs "use client" (already inside: TagInput)

```jsx
<TagInput label="Keywords" name="keywords" defaultValue={["pump"]} /><TagInput label="Keywords" value={tags} onChange={setTags} />
```

### Textarea
Multi-line text field. Same props as Input plus rows (default 4). Needs Input.jsx too.
Copy: components/Textarea.jsx, components/Input.jsx

```jsx
<Textarea label="Notes" name="notes" rows={3} />
```

### Toast
Short message that goes away on its own. Wrap the app once in <ToastProvider> (app/layout.js), then call useToast() in a client component. toast(message, { variant: success (default) | error | warning | info | violet, duration ms }). Errors stay until closed. Needs the .banner CSS.
Copy: components/Toast.jsx. needs "use client" (already inside: Toast)

```jsx
// app/layout.js: <body><ToastProvider>{children}</ToastProvider></body>
"use client";
import { useToast } from "@/components/Toast";
const toast = useToast();
toast("Changes saved");
toast("Order not found", { variant: "error" });
```

### Tooltip
Small hint on hover and keyboard focus (Escape hides it). Wrap exactly one button or link; it gets aria-describedby. text, placement: top | bottom, align: center | start | end (use start/end near a screen edge). Never the only label: icon-only buttons still need aria-label. Client component.
Copy: components/Tooltip.jsx. needs "use client" (already inside: Tooltip)

```jsx
<Tooltip text="Saves to the server">  <Button>Save changes</Button></Tooltip>
```

## Before you say you are done
- Only Arc components and the Arc colors are used. No other UI library, icon library, shadow or gradient.
- It works at 360px with no sideways scroll, and every button and link is at least 44px tall.
- Every field has a label and every icon-only button has an aria-label.
- You copied every file the components need (see "Copy:") and the whole globals.css.
- You looked at it about 360px wide (browser DevTools, device mode).
- If `npm run build` fails for a reason outside your code (the environment, for example), say so and say what you tried. Do not change the project config to hide it.
- Tell the user which files you added, in one short list.

## Source code

Copy these files into the project exactly as they are. The line numbers are in this file.

- app/globals.css: line 647
- lib/connection.js: line 864
- app/ping/route.js: line 960
- components/Accordion.jsx: line 969
- components/Avatar.jsx: line 1006
- components/Badge.jsx: line 1041
- components/Banner.jsx: line 1072
- components/Breadcrumb.jsx: line 1085
- components/BurgerMenu.jsx: line 1124
- components/Button.jsx: line 1207
- components/Card.jsx: line 1223
- components/Checkbox.jsx: line 1256
- components/Chip.jsx: line 1294
- components/ConnectionPill.jsx: line 1308
- components/Container.jsx: line 1331
- components/DatePicker.jsx: line 1355
- components/DayPager.jsx: line 1369
- components/Drawer.jsx: line 1435
- components/Dropdown.jsx: line 1448
- components/EmptyState.jsx: line 1510
- components/Flex.jsx: line 1536
- components/Form.jsx: line 1561
- components/Grid.jsx: line 1597
- components/Header.jsx: line 1615
- components/Input.jsx: line 1742
- components/Layout.jsx: line 1777
- components/Login.jsx: line 1830
- components/Modal.jsx: line 1989
- components/Pagination.jsx: line 2045
- components/Progress.jsx: line 2125
- components/Radio.jsx: line 2162
- components/ScanStep.jsx: line 2199
- components/Search.jsx: line 2252
- components/Select.jsx: line 2330
- components/Sidebar.jsx: line 2372
- components/Skeleton.jsx: line 2408
- components/Stepper.jsx: line 2440
- components/Switch.jsx: line 2489
- components/Table.jsx: line 2525
- components/Tabs.jsx: line 2576
- components/TagInput.jsx: line 2640
- components/Textarea.jsx: line 2746
- components/Toast.jsx: line 2757
- components/Tooltip.jsx: line 2833

### app/globals.css

```css
@import "tailwindcss";

@theme {
  --font-sans: "Segoe UI", Roboto, system-ui, sans-serif;

  --color-ink: #111827;
  --color-ink-2: #6b7280;
  --color-hairline: #e5e7eb;
  --color-control: #d1d5db;
  --color-hover: #f3f4f6;
  --color-focus: #9ca3af;
  --color-badge: #2563eb;

  --color-scan: #93c5fd;
  --color-scan-focus: #3b82f6;
  --color-scan-ring: #dbeafe;

  --color-success: #16a34a;
  --color-success-bg: #f0fdf4;
  --color-success-border: #bbf7d0;
  --color-error: #b91c1c;
  --color-error-bg: #fef2f2;
  --color-error-border: #fecaca;
  --color-warning: #c2410c;
  --color-warning-bg: #fff7ed;
  --color-warning-border: #fed7aa;

  --color-info: #1d4ed8;
  --color-info-bg: #eff6ff;
  --color-info-border: #bfdbfe;

  --color-violet: #6d28d9;
  --color-violet-bg: #f5f3ff;
  --color-violet-border: #ddd6fe;

  /* success text (green that passes AA on light green) and the neutral chip */
  --color-running: #15803d;
  --color-running-bg: #f0fdf4;
  --color-finished: #4b5563;
  --color-finished-bg: #f3f4f6;
}

@keyframes progress-slide {
  from {
    transform: translateX(-100%);
  }
  to {
    transform: translateX(250%);
  }
}

@layer base {
  body {
    @apply bg-white text-ink;
  }
  :focus-visible {
    outline: 2px solid var(--color-focus);
    outline-offset: 2px;
  }
  /* the page behind a Modal or Drawer does not scroll while it is open */
  html:has(dialog[open]) {
    overflow: hidden;
  }
}

@layer components {
  .banner {
    @apply rounded-md border px-4 py-3 text-sm;
  }
  /* success text uses --color-running (#15803d): the spec's #16a34a is 3.1:1 on #f0fdf4, below AA */
  .banner-success {
    @apply border-success-border bg-success-bg text-running;
  }
  .banner-error {
    @apply border-error-border bg-error-bg text-error;
  }
  .banner-warning {
    @apply border-warning-border bg-warning-bg text-warning;
  }
  .banner-info {
    @apply border-info-border bg-info-bg text-info;
  }
  .banner-violet {
    @apply border-violet-border bg-violet-bg text-violet;
  }
  .chip {
    @apply inline-flex items-center rounded-full bg-finished-bg px-2 py-0.5 text-xs whitespace-nowrap text-finished;
  }
  /* generic variants */
  .chip-neutral {
    @apply bg-finished-bg text-finished;
  }
  .chip-info {
    @apply bg-info-bg text-info;
  }
  .chip-success {
    @apply bg-success-bg text-running;
  }
  .chip-warning {
    @apply bg-warning-bg text-warning;
  }
  .chip-error {
    @apply bg-error-bg text-error;
  }
  .chip-violet {
    @apply bg-violet-bg text-violet;
  }
  .progress {
    @apply h-2 w-full overflow-hidden rounded-full bg-hover;
  }
  .progress-sm {
    @apply h-1;
  }
  .progress-lg {
    @apply h-3;
  }
  .progress-bar {
    @apply h-full rounded-full bg-ink transition-[width] duration-300 motion-reduce:transition-none;
  }
  .progress-bar-indeterminate {
    @apply w-2/5 animate-[progress-slide_1.2s_ease-in-out_infinite] motion-reduce:animate-none;
  }
  .progress-bar-red {
    @apply bg-error;
  }
  .progress-bar-green {
    @apply bg-running;
  }
  .progress-bar-orange {
    @apply bg-warning;
  }
  .progress-bar-violet {
    @apply bg-violet;
  }
  .progress-bar-blue {
    @apply bg-info;
  }
  /* a native select: the browser's own picker, which is the best one on phones */
  .select {
    @apply min-h-11 w-full cursor-pointer appearance-none rounded-md border border-control bg-white bg-size-[1.25rem] bg-position-[right_0.75rem_center] bg-no-repeat py-2 pr-10 pl-3 text-base text-ink hover:bg-hover disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-white sm:text-sm;
    background-image: url("data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%236b7280' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'><path d='m5 8 5 5 5-5'/></svg>");
  }
  .select-error {
    @apply border-error;
  }
  /* text input and textarea. 16px on phones: iOS zooms the page when a field below 16px gets focus */
  .input {
    @apply min-h-11 w-full rounded-md border border-control bg-white px-3 py-2 text-base text-ink placeholder:text-ink-2 hover:bg-hover disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-white sm:text-sm;
  }
  .input-error {
    @apply border-error;
  }
  /* a native dialog: the browser traps focus, closes on Escape, and makes the page behind inert */
  .modal {
    @apply m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-xl border border-hairline bg-white p-0 text-ink backdrop:bg-ink/50;
  }
  .modal-sm {
    @apply max-w-sm;
  }
  .modal-lg {
    @apply max-w-2xl;
  }
  /* a drawer: the same dialog, stuck to one edge. The body scrolls and the header and buttons stay */
  .modal-side {
    @apply m-0 h-dvh max-h-dvh w-[calc(100%-3rem)] max-w-sm overflow-hidden rounded-none open:flex open:flex-col;
  }
  .modal-right {
    @apply ml-auto border-y-0 border-r-0;
  }
  .modal-left {
    @apply mr-auto border-y-0 border-l-0;
  }
  .modal-bottom {
    @apply mt-auto h-auto max-h-[85dvh] w-full max-w-none rounded-t-xl border-x-0 border-b-0;
  }
  /* a checkbox drawn as a toggle. Off is gray (4.8:1 on white), on is black, and the knob also moves */
  .switch {
    @apply relative h-6 w-11 shrink-0 cursor-pointer appearance-none rounded-full bg-ink-2 transition-colors before:absolute before:top-0.5 before:left-0.5 before:size-5 before:rounded-full before:bg-white before:transition-transform checked:bg-ink checked:before:translate-x-5 disabled:cursor-not-allowed motion-reduce:transition-none motion-reduce:before:transition-none;
  }
  .card {
    @apply rounded-lg border border-hairline bg-white px-4 py-3 hover:border-focus;
  }
  .btn {
    @apply inline-flex min-h-11 cursor-pointer items-center justify-center rounded-md border border-control bg-white px-4 text-sm font-semibold text-ink select-none hover:bg-hover disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-white;
  }
  /* 44px on touch screens, compact with a mouse */
  .btn-xs {
    @apply px-3 text-xs pointer-fine:min-h-7 pointer-fine:px-2.5;
  }
  .btn-lg {
    @apply min-h-13 w-full px-5 text-base;
  }
  /* solid colors: white text passes WCAG AA on each */
  .btn-black {
    @apply border-ink bg-ink text-white hover:bg-ink/85 disabled:hover:bg-ink;
  }
  .btn-red {
    @apply border-error bg-error text-white hover:bg-error/85 disabled:hover:bg-error;
  }
  .btn-green {
    @apply border-running bg-running text-white hover:bg-running/85 disabled:hover:bg-running;
  }
  .btn-orange {
    @apply border-warning bg-warning text-white hover:bg-warning/85 disabled:hover:bg-warning;
  }
  .btn-violet {
    @apply border-violet bg-violet text-white hover:bg-violet/85 disabled:hover:bg-violet;
  }
  .btn-blue {
    @apply border-info bg-info text-white hover:bg-info/85 disabled:hover:bg-info;
  }
}
```

### lib/connection.js

```js
"use client";

import { useSyncExternalStore } from "react";

const PING_URL = process.env.NEXT_PUBLIC_PING_URL || "/ping";
const PING_EVERY_MS = 15000;
const PING_TIMEOUT_MS = 4000;

let online = true;
let timer, observer;
const listeners = new Set();

// The page itself plus same-origin iframes (the docs preview renders components inside one).
function documents() {
  const frames = [...document.querySelectorAll("iframe")].map((f) => {
    try {
      return f.contentDocument;
    } catch {
      return null;
    }
  });
  return [document, ...frames.filter(Boolean)];
}

// Offline: disable every [data-requires-online] element, remembering which were already disabled.
function apply() {
  for (const doc of documents()) {
    for (const el of doc.querySelectorAll("[data-requires-online]")) {
      if (!online) {
        if (el.dataset.wasDisabled === undefined) el.dataset.wasDisabled = el.disabled ? "1" : "";
        el.disabled = true;
      } else if (el.dataset.wasDisabled !== undefined) {
        el.disabled = el.dataset.wasDisabled === "1";
        delete el.dataset.wasDisabled;
      }
    }
  }
}

function set(next) {
  if (next === online) return;
  online = next;
  apply();
  listeners.forEach((l) => l());
}

async function ping() {
  if (!navigator.onLine) return set(false);
  try {
    const res = await fetch(PING_URL, {
      method: "HEAD",
      cache: "no-store",
      signal: AbortSignal.timeout(PING_TIMEOUT_MS),
    });
    set(res.ok);
  } catch {
    set(false);
  }
}

const goOffline = () => set(false);

function start() {
  window.addEventListener("online", ping);
  window.addEventListener("offline", goOffline);
  timer = setInterval(ping, PING_EVERY_MS);
  // buttons rendered while offline must be disabled too
  observer = new MutationObserver(() => !online && apply());
  observer.observe(document.body, { childList: true, subtree: true });
  ping();
}

function stop() {
  window.removeEventListener("online", ping);
  window.removeEventListener("offline", goOffline);
  clearInterval(timer);
  observer.disconnect();
}

function subscribe(listener) {
  if (listeners.size === 0) start();
  listeners.add(listener);
  return () => {
    listeners.delete(listener);
    if (listeners.size === 0) stop();
  };
}

export function useOnline() {
  return useSyncExternalStore(subscribe, () => online, () => true);
}
```

### app/ping/route.js

```js
// Reachability check for the connection pill. Any 2xx counts as online.
export function GET() {
  return Response.json({ ok: true });
}
```

### components/Accordion.jsx

```jsx
import { useId } from "react";

// Sections that open and close. Built on the native <details>, so the keyboard (Enter, Space), screen readers and
// "find in page" work with no JavaScript. items: [{ title, content, defaultOpen? }].
// single: opening one closes the others. Needs a browser from 2024 or later (older ones just let several stay open).
export default function Accordion({ items, single = false }) {
  const group = useId();
  return (
    <div className="divide-y divide-hairline overflow-hidden rounded-lg border border-hairline">
      {items.map((item) => (
        <details key={item.title} name={single ? group : undefined} open={item.defaultOpen} className="group">
          <summary className="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 px-4 py-2 text-sm font-semibold hover:bg-hover [&::-webkit-details-marker]:hidden">
            {item.title}
            <svg
              aria-hidden="true"
              viewBox="0 0 20 20"
              className="size-4 shrink-0 text-ink-2 group-open:rotate-180"
              fill="none"
              stroke="currentColor"
              strokeWidth="2.5"
              strokeLinecap="round"
              strokeLinejoin="round"
            >
              <path d="m5 8 5 5 5-5" />
            </svg>
          </summary>
          <div className="px-4 pt-1 pb-4 text-sm text-ink-2">{item.content}</div>
        </details>
      ))}
    </div>
  );
}
```

### components/Avatar.jsx

```jsx
// "Juan Dela Cruz" -> "JC", "Maria" -> "M"
export function initials(name) {
  const parts = name.trim().split(/\s+/);
  return ((parts[0]?.[0] ?? "") + (parts.length > 1 ? parts.at(-1)[0] : "")).toUpperCase();
}

const SIZE = { sm: "size-7 text-xs", md: "size-9 text-sm", lg: "size-12 text-base" };
// White text passes WCAG AA on each of these.
const COLOR = {
  black: "bg-ink",
  red: "bg-error",
  green: "bg-running",
  orange: "bg-warning",
  violet: "bg-violet",
  blue: "bg-badge",
};

// A round picture of a person: their photo if you pass src, otherwise their initials.
// name is required: it is the accessible name. size: "sm" 28px | "md" 36px (default) | "lg" 48px.
// color: "blue" (default) | "black" | "red" | "green" | "orange" | "violet". Only used for initials.
// shortcut: a src that fails to load shows a broken image. Check the URL before you pass it.
export default function Avatar({ name, src, size = "md", color = "blue", className = "" }) {
  const base = `inline-flex shrink-0 items-center justify-center rounded-full ${SIZE[size]} ${className}`;
  if (src) return <img src={src} alt={name} className={`${base} object-cover`} />;
  return (
    <span role="img" aria-label={name} className={`${base} ${COLOR[color]} font-semibold text-white select-none`}>
      {initials(name)}
    </span>
  );
}
```

### components/Badge.jsx

```jsx
// A small solid number or dot, for "3 unread". For a status word like "Packed" use Chip instead.
// count: number to show ("99+" past max). 0 shows nothing unless showZero. dot: a small dot instead of a number.
// label: what it means for a screen reader, like "unread orders". Always set it for a dot.
// color: "red" (default) | "black" | "green" | "orange" | "violet" | "blue".
// corner: pin it to the top right of its parent. The parent needs the "relative" class.
const COLOR = {
  red: "bg-error",
  black: "bg-ink",
  green: "bg-running",
  orange: "bg-warning",
  violet: "bg-violet",
  blue: "bg-info",
};

export default function Badge({ count, max = 99, dot = false, showZero = false, label, color = "red", corner = false }) {
  if (!dot && (count === undefined || (count === 0 && !showZero))) return null;
  const text = count > max ? `${max}+` : count;
  const shape = dot ? "size-2.5" : "h-5 min-w-5 px-1.5 text-xs font-semibold tabular-nums";
  const place = corner ? "absolute -top-1.5 -right-1.5 ring-2 ring-white" : "";
  return (
    <span className={`inline-flex items-center justify-center rounded-full text-white ${COLOR[color]} ${shape} ${place}`}>
      {!dot && text}
      {label && <span className="sr-only"> {label}</span>}
    </span>
  );
}
```

### components/Banner.jsx

```jsx
// variant: "success" | "error" | "warning" | "info" | "violet". Errors use role="alert" (interrupts), the rest role="status".
export default function Banner({ variant = "success", children }) {
  return (
    <div role={variant === "error" ? "alert" : "status"} className={`banner banner-${variant}`}>
      {children}
    </div>
  );
}
```

### components/Breadcrumb.jsx

```jsx
import Link from "next/link";

// The path to the current page: Home / Orders / O-2041. items: [{ label, href? }], first to last.
// The last item is the page you are on: it is not a link, and a screen reader hears "current page".
// A long trail wraps onto a second line instead of scrolling sideways.
export default function Breadcrumb({ items }) {
  return (
    <nav aria-label="Breadcrumb">
      <ol className="flex flex-wrap items-center text-sm">
        {items.map((item, i) => {
          const last = i === items.length - 1;
          return (
            <li key={item.label} className="flex items-center">
              {last || !item.href ? (
                <span aria-current={last ? "page" : undefined} className="px-1 font-semibold wrap-break-word">
                  {item.label}
                </span>
              ) : (
                <Link href={item.href} className="flex min-h-11 items-center rounded-md px-1 text-ink-2 hover:bg-hover hover:text-ink">
                  {item.label}
                </Link>
              )}
              {!last && (
                <svg aria-hidden="true" viewBox="0 0 16 16" className="mx-0.5 size-4 shrink-0 text-ink-2" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                  <path d="m6 3 5 5-5 5" />
                </svg>
              )}
            </li>
          );
        })}
      </ol>
    </nav>
  );
}
```

### components/BurgerMenu.jsx

```jsx
"use client";

import { useEffect, useId, useRef, useState } from "react";

// Menu button + dropdown panel. Closes on Escape, outside click, or choosing a link.
// Default trigger is a burger icon; pass `trigger` (+ `buttonClass`, `title`) for something else, align="right" to open leftward.
export default function BurgerMenu({
  label = "Open menu",
  align = "left",
  trigger,
  buttonClass = "size-11 rounded-md hover:bg-hover",
  title,
  children,
}) {
  const id = useId();
  const root = useRef(null);
  const button = useRef(null);
  const [open, setOpen] = useState(false);

  useEffect(() => {
    if (!open) return;
    const onKey = (e) => {
      if (e.key !== "Escape") return;
      setOpen(false);
      button.current.focus();
    };
    const onClick = (e) => !root.current.contains(e.target) && setOpen(false);
    // the menu may live in an iframe (the docs preview), so listen on its own document too
    const docs = new Set([root.current.ownerDocument, document]);
    docs.forEach((d) => {
      d.addEventListener("keydown", onKey);
      d.addEventListener("click", onClick);
    });
    return () =>
      docs.forEach((d) => {
        d.removeEventListener("keydown", onKey);
        d.removeEventListener("click", onClick);
      });
  }, [open]);

  return (
    <div ref={root} className="relative">
      <button
        ref={button}
        type="button"
        aria-label={label}
        aria-expanded={open}
        aria-controls={id}
        title={title}
        onClick={() => setOpen(!open)}
        className={`relative flex shrink-0 cursor-pointer items-center justify-center ${buttonClass}`}
      >
        {trigger ?? (
          <svg
            aria-hidden="true"
            viewBox="0 0 24 24"
            className="size-6"
            fill="none"
            stroke="currentColor"
            strokeWidth="2.5"
            strokeLinecap="round"
          >
            {open ? <path d="M6 6l12 12M18 6 6 18" /> : <path d="M4 7h16M4 12h16M4 17h16" />}
          </svg>
        )}
      </button>
      {open && (
        <div
          id={id}
          onClick={(e) => e.target.closest("a, button") && setOpen(false)}
          className={`absolute top-full z-10 mt-2 ${align === "right" ? "right-0" : "left-0"} flex max-h-[75vh] w-64 max-w-[calc(100vw-2rem)] flex-col gap-1 overflow-y-auto rounded-xl border border-hairline bg-white p-2`}
        >
          {children}
        </div>
      )}
    </div>
  );
}
```

### components/Button.jsx

```jsx
// size: undefined | "xs" | "lg"
// color: undefined (outline) | "black" | "red" | "green" | "orange" | "violet" | "blue"
export default function Button({ size, color, className = "", type = "button", ...props }) {
  return (
    <button
      type={type}
      className={["btn", size && `btn-${size}`, color && `btn-${color}`, className].filter(Boolean).join(" ")}
      {...props}
    />
  );
}
```

### components/Card.jsx

```jsx
const nf = new Intl.NumberFormat("en-US");

// stats: [{ label, value, unit? }]. value is a number (shown with commas) or text like "10:42". chips and action are any nodes.
// The card is not clickable: put a Button or link in action.
export default function Card({ name, chips, stats = [], action }) {
  return (
    <div className="card flex flex-col hover:border-hairline gap-3 sm:flex-row sm:items-center sm:gap-6">
      <div className="min-w-0 sm:flex-1">
        <div className="font-semibold wrap-break-word">{name}</div>
        {chips && <div className="mt-1 flex flex-wrap gap-1.5">{chips}</div>}
      </div>
      {stats.length > 0 && (
        <dl className="flex flex-wrap gap-x-6 gap-y-2 tabular-nums sm:text-right">
          {stats.map(({ label, value, unit }) => (
            <div key={label}>
              <dt className="text-xs text-ink-2">{label}</dt>
              <dd className="text-sm font-semibold">
                {typeof value === "number" ? nf.format(value) : value}
                {unit && <span className="font-normal text-ink-2"> {unit}</span>}
              </dd>
            </div>
          ))}
        </dl>
      )}
      {action && <div className="*:w-full sm:*:w-auto">{action}</div>}
    </div>
  );
}
```

### components/Checkbox.jsx

```jsx
import { useId } from "react";

// A native checkbox with a label, an optional hint and an error. The whole row is the click target and 44px tall.
// label is required. error shows red text under the label and marks the field invalid.
// type is for Radio, which reuses this: leave it out.
// shortcut: no indeterminate (mixed) state. Set input.indeterminate from a ref if you need one.
export default function Checkbox({ label, hint, error, type = "checkbox", className = "", ...props }) {
  const id = useId();
  const note = error ?? hint;
  return (
    <label
      htmlFor={id}
      className={`flex min-h-11 cursor-pointer items-start gap-3 py-2.5 has-disabled:cursor-not-allowed has-disabled:opacity-40 ${className}`}
    >
      <input
        id={id}
        type={type}
        aria-invalid={error ? true : undefined}
        aria-describedby={note ? `${id}-note` : undefined}
        className="mt-px size-5 shrink-0 cursor-pointer accent-ink disabled:cursor-not-allowed"
        {...props}
      />
      <span className="text-sm">
        {label}
        {note && (
          <span id={`${id}-note`} className={`block text-xs ${error ? "text-error" : "text-ink-2"}`}>
            {note}
          </span>
        )}
      </span>
    </label>
  );
}
```

### components/Chip.jsx

```jsx
// variant: "neutral" | "info" | "success" | "warning" | "error" | "violet"
// Label defaults to the variant name in sentence case.
export default function Chip({ variant, children }) {
  return (
    <span className={`chip chip-${variant}`}>
      {children ?? variant[0].toUpperCase() + variant.slice(1)}
    </span>
  );
}
```

### components/ConnectionPill.jsx

```jsx
"use client";

import { useOnline } from "@/lib/connection";

// Mounting this (the Header does) starts the connection check and disables [data-requires-online] when offline.
export default function ConnectionPill() {
  const online = useOnline();
  return (
    <span
      role="status"
      className={`rounded-full px-2.5 py-1 text-xs font-semibold ${
        online ? "bg-running-bg text-running" : "bg-error-bg text-error"
      }`}
    >
      {online ? "Online" : "Offline"}
    </span>
  );
}
```

### components/Container.jsx

```jsx
// Centers content and limits its width. Gutter: 16px on phones, 24px from sm, 32px from lg.
// size: "sm" | "md" | "lg" | "xl" | "2xl" | "full"  (max width 640 / 768 / 1024 / 1280 / 1536 px / none)
const SIZES = {
  sm: "max-w-[40rem]",
  md: "max-w-[48rem]",
  lg: "max-w-[64rem]",
  xl: "max-w-[80rem]",
  "2xl": "max-w-[96rem]",
  full: "max-w-none",
};

export default function Container({ size = "xl", as: Tag = "div", className = "", ...props }) {
  return (
    <Tag
      className={["mx-auto w-full px-4 sm:px-6 lg:px-8", SIZES[size], className].filter(Boolean).join(" ")}
      {...props}
    />
  );
}
```

### components/DatePicker.jsx

```jsx
import Input from "./Input";

// A date field. It is the browser's own date input, so a phone shows its calendar or wheel, you can also type the
// date, and the order of day, month and year follows the person's language. Same props as Input.
// value and min/max are "YYYY-MM-DD", the same format DayPager uses.
// For a time use Input type="time", and for both Input type="datetime-local".
export default function DatePicker(props) {
  return <Input type="date" {...props} />;
}
```

### components/DayPager.jsx

```jsx
"use client";

import { useState } from "react";
import Button from "./Button";

const fmt = new Intl.DateTimeFormat("en-US", {
  weekday: "short",
  month: "short",
  day: "numeric",
  year: "numeric",
  timeZone: "UTC",
});

function Chevron({ d }) {
  return (
    <svg
      aria-hidden="true"
      viewBox="0 0 16 16"
      className="size-4"
      fill="none"
      stroke="currentColor"
      strokeWidth="2.5"
      strokeLinecap="round"
      strokeLinejoin="round"
    >
      <path d={d} />
    </svg>
  );
}

// days: [{ date: "YYYY-MM-DD", content }], oldest first. Only one day is rendered.
// today: "YYYY-MM-DD" from the caller, so server and browser never disagree on the date.
export default function DayPager({ days, today }) {
  const todayIndex = days.findIndex((d) => d.date === today);
  const [i, setI] = useState(todayIndex >= 0 ? todayIndex : days.length - 1);
  const day = days[i];
  if (!day) return null;

  return (
    <section>
      <div className="flex flex-wrap items-center gap-2">
        <h3 aria-live="polite" className="w-full text-sm font-semibold tabular-nums sm:mr-auto sm:w-auto">
          {fmt.format(new Date(day.date))}
          {day.date === today && <span className="font-normal text-ink-2"> · Today</span>}
        </h3>
        <Button className="gap-1.5" disabled={i === 0} onClick={() => setI(i - 1)}>
          <Chevron d="M10 3 5 8l5 5" />
          Earlier
        </Button>
        <Button disabled={todayIndex < 0 || i === todayIndex} onClick={() => setI(todayIndex)}>
          Today
        </Button>
        <Button className="gap-1.5" disabled={i === days.length - 1} onClick={() => setI(i + 1)}>
          Later
          <Chevron d="m6 3 5 5-5 5" />
        </Button>
      </div>
      <div className="mt-3">{day.content}</div>
    </section>
  );
}
```

### components/Drawer.jsx

```jsx
import Modal from "./Modal";

// A panel that slides in from the side of the screen, for filters, a form, or details that should not leave the page.
// It is a Modal stuck to an edge, so it has the same props and the same keyboard and screen reader support.
// side: "right" (default) | "left" | "bottom". On a phone "bottom" feels most natural for a short list.
export default function Drawer({ side = "right", ...props }) {
  return <Modal side={side} {...props} />;
}
```

### components/Dropdown.jsx

```jsx
import BurgerMenu from "./BurgerMenu";

const Chevron = () => (
  <svg aria-hidden="true" viewBox="0 0 20 20" className="size-4" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
    <path d="m5 8 5 5 5-5" />
  </svg>
);
const Dots = () => (
  <svg aria-hidden="true" viewBox="0 0 24 24" className="size-5" fill="currentColor">
    <circle cx="12" cy="5" r="2" />
    <circle cx="12" cy="12" r="2" />
    <circle cx="12" cy="19" r="2" />
  </svg>
);

// A button that opens a list of actions. Built on BurgerMenu, so it closes on Escape, a click outside, or choosing an item.
// label: the button text (or its accessible name when iconOnly). align: "left" | "right" (which edge the list lines up with).
// items: [{ label, href? , onClick?, color?: "red" }, "divider", ...]. href makes a link, onClick makes a button.
// iconOnly: show three dots instead of the label.
// Needs a client file when items have onClick.
export default function Dropdown({ label, items, align = "left", iconOnly = false }) {
  return (
    // self-start: in a stretching flex row the menu wrapper would be as tall as the row, and the list would open far below the button
    <div className="self-start">
    <BurgerMenu
      label={label}
      align={align}
      title={iconOnly ? label : undefined}
      trigger={
        iconOnly ? (
          <Dots />
        ) : (
          <>
            {label}
            <Chevron />
          </>
        )
      }
      buttonClass={iconOnly ? "size-11 rounded-md hover:bg-hover" : "btn gap-2 px-3"}
    >
      {items.map((item, i) => {
        if (item === "divider") return <hr key={i} className="my-1 border-hairline" />;
        const cls = `flex min-h-11 w-full cursor-pointer items-center rounded-md px-3 text-left text-sm hover:bg-hover ${item.color === "red" ? "text-error" : ""}`;
        return item.href ? (
          <a key={item.label} href={item.href} className={cls}>
            {item.label}
          </a>
        ) : (
          <button key={item.label} type="button" onClick={item.onClick} className={cls}>
            {item.label}
          </button>
        );
      })}
    </BurgerMenu>
    </div>
  );
}
```

### components/EmptyState.jsx

```jsx
// What to show when a list, a table or a search has nothing in it. Say what is missing and what to do next.
// title is required. description is one short sentence. action is a node, usually a Button.
// icon: your own svg, or false for none. as: heading element, "h2" by default. Use the level that fits your page.
const Inbox = () => (
  <svg aria-hidden="true" viewBox="0 0 24 24" className="size-6" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
    <path d="M3 13h5l1 3h6l1-3h5M5 5h14l2 8v6H3v-6z" />
  </svg>
);

export default function EmptyState({ title, description, action, icon, as: Heading = "h2", className = "" }) {
  return (
    <div className={`flex flex-col items-center rounded-lg border border-dashed border-control px-4 py-10 text-center ${className}`}>
      {icon !== false && (
        <div className="mb-3 flex size-12 items-center justify-center rounded-full bg-hover text-ink-2">{icon ?? <Inbox />}</div>
      )}
      <Heading className="text-base font-semibold">{title}</Heading>
      {description && <p className="mt-1 max-w-sm text-sm text-ink-2">{description}</p>}
      {action && <div className="mt-4">{action}</div>}
    </div>
  );
}
```

### components/Flex.jsx

```jsx
// direction: "row" | "col" | "stack" (stack = column on phones, row from sm)
// align: "start" | "center" | "end" | "stretch"   justify: "start" | "center" | "end" | "between"
// wrap: let items drop to the next line instead of squeezing.   gap: 2 | 4 | 6 (8 / 16 / 24 px)
const DIRECTION = { row: "flex-row", col: "flex-col", stack: "flex-col sm:flex-row" };
const ALIGN = { start: "items-start", center: "items-center", end: "items-end", stretch: "items-stretch" };
const JUSTIFY = { start: "justify-start", center: "justify-center", end: "justify-end", between: "justify-between" };
const GAP = { 2: "gap-2", 4: "gap-4", 6: "gap-6" };

export default function Flex({
  direction = "row",
  align = "stretch",
  justify = "start",
  wrap = false,
  gap = 4,
  className = "",
  ...props
}) {
  const cls = ["flex", DIRECTION[direction], ALIGN[align], JUSTIFY[justify], wrap && "flex-wrap", GAP[gap], className];
  return <div className={cls.filter(Boolean).join(" ")} {...props} />;
}
```

### components/Form.jsx

```jsx
"use client";

import { useFormStatus } from "react-dom";
import Banner from "./Banner";
import Button from "./Button";

// A form with even spacing: fields stacked 16px apart, an error message on top, buttons at the bottom.
// error: a message for the whole form, like "Could not save. Try again". Put errors for one field on that field with its own error prop.
// actions: the buttons. On a phone they stack with the last one on top, so put the main one last: <><Button>Cancel</Button><SubmitButton /></>.
// Other props go to the form: action (a server action or a function), onSubmit, method. The browser checks required fields itself.
export default function Form({ error, actions, className = "", children, ...props }) {
  return (
    <form className={`flex flex-col gap-4 ${className}`} {...props}>
      {error && <Banner variant="error">{error}</Banner>}
      {children}
      {actions && <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">{actions}</div>}
    </form>
  );
}

// The submit button. While the form's action is running it is turned off and shows pendingLabel, so a double tap cannot send twice.
// It also turns off while the app is offline (data-requires-online).
// size="lg" makes it full width. disabled keeps it off, for example until a field is filled.
export function SubmitButton({ children = "Save", pendingLabel = "Saving…", color = "blue", size, disabled = false }) {
  const { pending } = useFormStatus();
  return (
    <Button type="submit" color={color} size={size} disabled={pending || disabled} aria-busy={pending || undefined} data-requires-online>
      {pending ? pendingLabel : children}
    </Button>
  );
}
```

### components/Grid.jsx

```jsx
// cols: 1 | 2 | 3 | 4. Phones always get fewer columns: 2 -> 1 then 2 from sm, 3 -> 1, 2 from sm, 3 from lg, 4 -> 2, then 4 from lg.
// gap: 2 | 4 | 6 (8 / 16 / 24 px)
const COLS = {
  1: "grid-cols-1",
  2: "grid-cols-1 sm:grid-cols-2",
  3: "grid-cols-1 sm:grid-cols-2 lg:grid-cols-3",
  4: "grid-cols-2 lg:grid-cols-4",
};
const GAP = { 2: "gap-2", 4: "gap-4", 6: "gap-6" };

export default function Grid({ cols = 3, gap = 4, className = "", ...props }) {
  return <div className={["grid", COLS[cols], GAP[gap], className].filter(Boolean).join(" ")} {...props} />;
}
```

### components/Header.jsx

```jsx
import Link from "next/link";
import BurgerMenu from "./BurgerMenu";
import { initials } from "./Avatar";
import ConnectionPill from "./ConnectionPill";

const LINK = {
  default: "rounded-md hover:bg-hover aria-[current]:font-semibold",
  tabs: "rounded-t-md border-b-2 border-transparent hover:bg-hover aria-[current]:border-black aria-[current]:font-semibold",
};

function NavLinks({ nav, active, variant }) {
  return nav.map(([label, href]) => (
    <Link
      key={href}
      href={href}
      aria-current={href === active ? "page" : undefined}
      className={`flex min-h-11 items-center px-3 text-sm ${LINK[variant] ?? LINK.default}`}
    >
      {label}
    </Link>
  ));
}

// variant: "default" (top row: title on the left; Online pill, user badge, Logout and ? on the right. The nav links sit on a row
// below it, always in view, never behind a Menu button) | "tabs" (the same, with the links as underlined tabs) | "minimal" (no nav, no logout)
// | "burger" (nav and logout live in a burger menu at every width)
// | "account" (the initials badge is the menu button: nav and logout open under it).
// guideHref: where the ? button goes (default /guide). Pass your help page, or null to hide the button.
// title: app name. nav: [[label, href], ...]. active: href of the current page.
// logoutAction: URL or server action (POST).
// wide: use the wider 1280px frame (instead of 1024px) so the header lines up with a contained Layout.
export default function Header({
  variant = "default",
  title,
  subtitle,
  user,
  active,
  nav = [],
  logoutAction = "/logout",
  guideHref = "/guide",
  wide = false,
}) {
  const minimal = variant === "minimal";
  const tabs = variant === "tabs";
  const burger = variant === "burger";
  const account = variant === "account" && !!user;
  const showNav = !minimal && nav.length > 0;
  const inline = !minimal && !burger && !account; // Logout in the top row, and the nav links (if any) on a row below

  return (
    <header className="border-b border-hairline bg-white">
      <div className={`mx-auto flex ${wide ? "max-w-7xl" : "max-w-5xl"} flex-wrap items-center gap-x-2 gap-y-2 px-4 py-3 sm:gap-x-3`}>
        {burger && (
          <BurgerMenu>
            {showNav && <NavLinks nav={nav} active={active} variant="default" />}
            <form action={logoutAction} method="post" className="mt-1 border-t border-hairline pt-2">
              <button className="btn w-full">Logout</button>
            </form>
          </BurgerMenu>
        )}

        <div className="min-w-24 flex-1">
          <div className="text-lg font-semibold wrap-break-word sm:text-xl">{title}</div>
          {subtitle && <p className="text-sm text-ink-2">{subtitle}</p>}
        </div>

        <ConnectionPill />

        {account && (
          <BurgerMenu
            align="right"
            label="Open account menu"
            title={user}
            buttonClass="size-9 rounded-full bg-badge text-sm font-semibold text-white after:absolute after:-inset-1"
            trigger={initials(user)}
          >
            <p className="px-3 py-1 text-xs text-ink-2">{user}</p>
            {showNav && <NavLinks nav={nav} active={active} variant="default" />}
            <form action={logoutAction} method="post" className="mt-1 border-t border-hairline pt-2">
              <button className="btn w-full">Logout</button>
            </form>
          </BurgerMenu>
        )}

        {user && !account && (
          <span
            title={user}
            aria-label={user}
            role="img"
            className="flex size-9 shrink-0 items-center justify-center rounded-full bg-badge text-sm font-semibold text-white"
          >
            {initials(user)}
          </span>
        )}

        {inline && (
          <form action={logoutAction} method="post">
            <button className="btn px-3">Logout</button>
          </form>
        )}

        {/* 36px circle, ::after stretches the tap area to 44px */}
        {guideHref && (
          <Link
            href={guideHref}
            aria-label="Open guide"
            className="relative flex size-9 shrink-0 items-center justify-center rounded-full border border-control text-sm font-semibold hover:bg-hover after:absolute after:-inset-1"
          >
            ?
          </Link>
        )}

      </div>

      {inline && showNav && (
        <nav aria-label="Main" className={`mx-auto flex flex-wrap ${wide ? "max-w-7xl" : "max-w-5xl"} gap-x-1 px-4 ${tabs ? "" : "pb-2"}`}>
          <NavLinks nav={nav} active={active} variant={tabs ? "tabs" : "default"} />
        </nav>
      )}
    </header>
  );
}
```

### components/Input.jsx

```jsx
import { useId } from "react";

// A text field with a label, an optional hint and an error. label is required: it is the accessible name.
// error replaces the hint, turns the border red and marks the field invalid.
// type: "text" (default) | "email" | "password" | "number" | "tel" | "search" | ... Other props go to the input.
// as="textarea" is for Textarea, which reuses this: leave it out.
export default function Input({ label, hint, error, as: Tag = "input", className = "", ...props }) {
  const id = useId();
  const note = error ?? hint;
  const cls = ["input", Tag === "textarea" && "resize-y", error && "input-error"].filter(Boolean).join(" ");
  return (
    <div className={className}>
      <label htmlFor={id} className="mb-1 block text-sm font-semibold">
        {label}
      </label>
      <Tag
        id={id}
        aria-invalid={error ? true : undefined}
        aria-describedby={note ? `${id}-note` : undefined}
        className={cls}
        {...props}
      />
      {note && (
        <p id={`${id}-note`} className={`mt-1 text-sm ${error ? "text-error" : "text-ink-2"}`}>
          {note}
        </p>
      )}
    </div>
  );
}
```

### components/Layout.jsx

```jsx
"use client";

import { useState } from "react";
import Button from "./Button";
import Drawer from "./Drawer";

// The frame of an app page: header on top, a sidebar on the left, your page in the middle.
// header: usually <Header />. sidebar: usually <Sidebar />. children: the page.
// From lg the sidebar sits beside the page and stays in view. On a phone it hides behind a Menu button and opens as a Drawer,
// which closes by itself when a link inside it is tapped. Leave out sidebar for a simple page with only a header.
// A "Skip to content" link appears when a keyboard user presses Tab, so they can jump past the menu.
// shortcut: the sidebar sticks to the top of the screen, not under the header. Fine with a header that scrolls away.
// contained: stop at 1280px and center, instead of stretching across a wide screen. Pair it with <Header wide /> so the two line up.
export default function Layout({ header, sidebar, menuLabel = "Menu", contained = false, children }) {
  const [open, setOpen] = useState(false);
  return (
    <div className="min-h-dvh bg-white">
      <a
        href="#main"
        className="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:border focus:border-ink focus:bg-white focus:px-3 focus:py-2 focus:text-sm"
      >
        Skip to content
      </a>
      {header}
      <div className={`${contained ? "mx-auto max-w-7xl" : ""} ${sidebar ? "lg:grid lg:grid-cols-[16rem_1fr]" : ""}`}>
        {sidebar && (
          <>
            <aside className="hidden overflow-y-auto border-r border-hairline p-3 lg:sticky lg:top-0 lg:block lg:h-dvh">{sidebar}</aside>
            <div className="border-b border-hairline p-2 lg:hidden">
              <Button onClick={() => setOpen(true)} aria-haspopup="dialog" className="gap-2 px-3">
                <svg aria-hidden="true" viewBox="0 0 24 24" className="size-5" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round">
                  <path d="M4 7h16M4 12h16M4 17h16" />
                </svg>
                {menuLabel}
              </Button>
              <Drawer open={open} onClose={() => setOpen(false)} side="left" title={menuLabel}>
                <div onClick={(e) => e.target.closest("a") && setOpen(false)}>{sidebar}</div>
              </Drawer>
            </div>
          </>
        )}
        <main id="main" className="min-w-0 p-4 sm:p-6 lg:p-8">
          {children}
        </main>
      </div>
    </div>
  );
}
```

### components/Login.jsx

```jsx
"use client";

import { useId, useState } from "react";
import Banner from "./Banner";
import ConnectionPill from "./ConnectionPill";
import { SubmitButton } from "./Form";

// A login screen: logo, title, the fields, and a full-width Login button. title is required.
// method="id" (default): one field for a barcode ID. A scanner types it and presses Enter, which sends the form.
// method="password": Email and Password, with a button to show the password and an optional "Forgot password?" link.
// The first field has focus when the page opens. The Login button stays off until every field is filled,
// and shows "Signing in…" while action runs.
// logo: any node. subtitle, hint and footer are one short line each. label and placeholder change the first field.
// action: a function or server action that gets the form data: data.get("id") or data.get("email") and data.get("password").
// error: a message when the login failed. card: put the form in a bordered box. showConnection: the Online pill at the bottom right.
// Other props (like data-*) go to the form.
export default function Login({
  logo,
  title,
  subtitle,
  method = "id",
  label,
  placeholder,
  hint,
  passwordLabel = "Password",
  forgotHref,
  footer = "Authorized employees only",
  name,
  action,
  error,
  card = false,
  autoFocus = true,
  showConnection = true,
  ...props
}) {
  const id = useId();
  const [filled, setFilled] = useState(false);
  const [show, setShow] = useState(false);
  const password = method === "password";
  const first = {
    label: label ?? (password ? "Email" : "Employee ID"),
    placeholder: placeholder ?? (password ? "name@company.com" : "Scan or enter Employee ID"),
    hint: hint ?? (password ? undefined : "Scan your ID barcode or enter it manually."),
    name: name ?? (password ? "email" : "id"),
  };

  return (
    <div className="flex min-h-dvh flex-col items-center justify-center px-4 py-10">
      <div className="w-full max-w-sm">
        <div className="mb-8 flex flex-col items-center text-center">
          {logo && <div className="mb-4">{logo}</div>}
          <h1 className="text-2xl font-semibold">{title}</h1>
          {subtitle && <p className="mt-1 text-sm text-ink-2">{subtitle}</p>}
        </div>

        <form
          action={action}
          // every required field must have text before Login turns on
          onChange={(e) => setFilled([...e.currentTarget.elements].filter((el) => el.required).every((el) => el.value.trim() !== ""))}
          {...props}
          className={`flex flex-col gap-4 ${card ? "rounded-xl border border-hairline p-5" : ""}`}
        >
          {error && <Banner variant="error">{error}</Banner>}

          <div>
            <label htmlFor={id} className="mb-1 block text-sm font-semibold">
              {first.label}
            </label>
            <div className="relative">
              {!password && (
                <svg aria-hidden="true" viewBox="0 0 24 24" className="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-ink-2" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                  <path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M7 12h10" />
                </svg>
              )}
              <input
                id={id}
                name={first.name}
                type={password ? "email" : "text"}
                required
                autoFocus={autoFocus}
                autoComplete={password ? "username" : "off"}
                autoCapitalize="off"
                spellCheck={false}
                enterKeyHint={password ? "next" : "go"}
                placeholder={first.placeholder}
                aria-invalid={error ? true : undefined}
                aria-describedby={first.hint ? `${id}-hint` : undefined}
                className={`input ${password ? "" : "pl-10"} ${error ? "input-error" : ""}`}
              />
            </div>
            {first.hint && (
              <p id={`${id}-hint`} className="mt-1 text-xs text-ink-2">
                {first.hint}
              </p>
            )}
          </div>

          {password && (
            <div>
              <label htmlFor={`${id}-password`} className="mb-1 block text-sm font-semibold">
                {passwordLabel}
              </label>
              <div className="relative">
                <input
                  id={`${id}-password`}
                  name="password"
                  type={show ? "text" : "password"}
                  required
                  autoComplete="current-password"
                  enterKeyHint="go"
                  aria-invalid={error ? true : undefined}
                  className={`input pr-11 ${error ? "input-error" : ""}`}
                />
                <button
                  type="button"
                  aria-label="Show password"
                  aria-pressed={show}
                  onClick={() => setShow(!show)}
                  className="absolute top-0 right-0 flex size-11 cursor-pointer items-center justify-center rounded-md text-ink-2 hover:text-ink"
                >
                  <svg aria-hidden="true" viewBox="0 0 24 24" className="size-5" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z" />
                    <circle cx="12" cy="12" r="3" />
                    {show && <path d="M4 4l16 16" />}
                  </svg>
                </button>
              </div>
              {forgotHref && (
                <a href={forgotHref} className="mt-1 flex min-h-11 items-center text-sm underline">
                  Forgot password?
                </a>
              )}
            </div>
          )}

          <SubmitButton color="black" size="lg" pendingLabel="Signing in…" disabled={!filled}>
            Login
            <svg aria-hidden="true" viewBox="0 0 16 16" className="ml-2 size-4" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
              <path d="M3 8h10M9 4l4 4-4 4" />
            </svg>
          </SubmitButton>
        </form>

        {footer && <p className="mt-6 border-t border-hairline pt-4 text-center text-xs text-ink-2">{footer}</p>}
      </div>

      {showConnection && (
        <div className="fixed right-4 bottom-4">
          <ConnectionPill />
        </div>
      )}
    </div>
  );
}
```

### components/Modal.jsx

```jsx
"use client";

import { useEffect, useId, useRef } from "react";

// A dialog on top of the page. Controlled: you own `open`, and onClose runs on the X, Escape, or a click outside.
// title is required (it names the dialog). actions: buttons shown in a footer.
// size: undefined | "sm" | "lg"
// side: "left" | "right" | "bottom" turns it into a drawer that sticks to that edge. Use the Drawer component for that.
export default function Modal({ open, onClose, title, size, side, actions, children }) {
  const id = useId();
  const dialog = useRef(null);

  useEffect(() => {
    const d = dialog.current;
    if (open && !d.open) d.showModal();
    if (!open && d.open) d.close();
    // the page behind must not scroll while the modal is open
    d.ownerDocument.documentElement.style.overflow = open ? "hidden" : "";
    return () => {
      d.ownerDocument.documentElement.style.overflow = "";
    };
  }, [open]);

  return (
    <dialog
      ref={dialog}
      aria-labelledby={id}
      onClose={onClose}
      onClick={(e) => e.target === e.currentTarget && onClose()}
      className={["modal", side ? `modal-side modal-${side}` : size && `modal-${size}`].filter(Boolean).join(" ")}
    >
      <div className="flex shrink-0 items-start justify-between gap-2 border-b border-hairline py-2 pr-2 pl-4">
        <h2 id={id} className="py-2 text-base font-semibold">
          {title}
        </h2>
        <button
          type="button"
          aria-label="Close"
          onClick={onClose}
          className="flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-md hover:bg-hover"
        >
          <svg aria-hidden="true" viewBox="0 0 24 24" className="size-5" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round">
            <path d="M6 6l12 12M18 6 6 18" />
          </svg>
        </button>
      </div>
      <div className="flex-1 overflow-y-auto p-4 text-sm">{children}</div>
      {actions && <div className="flex shrink-0 flex-col-reverse gap-2 border-t border-hairline p-4 sm:flex-row sm:justify-end">{actions}</div>}
    </dialog>
  );
}
```

### components/Pagination.jsx

```jsx
// Previous / Next and page numbers for a long list. page starts at 1.
// Two ways to use it. Links (works on the server, the URL holds the page): hrefFor={(p) => `?page=${p}`}.
// Buttons (the page lives in state): onChange={(p) => setPage(p)}.
// On a phone it shows "Page 2 of 10" between the two buttons. From sm it shows the numbers, with … for the gaps.
function Item({ href, onClick, disabled, current, label, className = "", children }) {
  const cls = `btn min-w-11 ${current ? "btn-black" : ""} ${className}`;
  if (href && !disabled) {
    return (
      <a href={href} aria-label={label} aria-current={current ? "page" : undefined} className={cls}>
        {children}
      </a>
    );
  }
  return (
    <button type="button" onClick={onClick} disabled={disabled} aria-label={label} aria-current={current ? "page" : undefined} className={cls}>
      {children}
    </button>
  );
}

// 1, …, page-1, page, page+1, …, last. A gap of one page shows that page instead of "…".
function pagesToShow(page, last) {
  const set = [...new Set([1, last, page - 1, page, page + 1])].filter((n) => n >= 1 && n <= last).sort((a, b) => a - b);
  const out = [];
  set.forEach((n, i) => {
    const gap = n - set[i - 1];
    if (gap === 2) out.push(n - 1);
    else if (gap > 2) out.push("gap" + n);
    out.push(n);
  });
  return out;
}

const Chevron = ({ d }) => (
  <svg aria-hidden="true" viewBox="0 0 16 16" className="size-4" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
    <path d={d} />
  </svg>
);

export default function Pagination({ page, pageCount, hrefFor, onChange }) {
  if (pageCount <= 1) return null;
  page = Math.min(Math.max(page, 1), pageCount); // a page past the end (after a search, for example) shows the last one
  const go = (p) => ({ href: hrefFor?.(p), onClick: () => onChange?.(p) });
  return (
    <nav aria-label="Pagination" className="flex items-center justify-between gap-2 sm:justify-center">
      <Item {...go(page - 1)} disabled={page <= 1} className="gap-1 px-3">
        <Chevron d="M10 3 5 8l5 5" />
        Previous
      </Item>
      <p className="text-sm text-ink-2 tabular-nums sm:hidden" aria-hidden="true">
        Page {page} of {pageCount}
      </p>
      <p className="sr-only" aria-live="polite">
        Page {page} of {pageCount}
      </p>
      <div className="hidden items-center gap-1 sm:flex">
        {pagesToShow(page, pageCount).map((n) =>
          typeof n === "string" ? (
            <span key={n} aria-hidden="true" className="flex min-w-8 justify-center text-ink-2">
              …
            </span>
          ) : (
            <Item key={n} {...go(n)} current={n === page} label={`Page ${n}`}>
              {n}
            </Item>
          ),
        )}
      </div>
      <Item {...go(page + 1)} disabled={page >= pageCount} className="gap-1 px-3">
        Next
        <Chevron d="m6 3 5 5-5 5" />
      </Item>
    </nav>
  );
}
```

### components/Progress.jsx

```jsx
// value: 0 to 100. Leave it out when you do not know how long it takes (indeterminate).
// color: undefined (black) | "red" | "green" | "orange" | "violet" | "blue"   size: undefined | "sm" | "lg"
// label is the accessible name. showLabel also prints it, with the percentage, above the bar.
export default function Progress({ value, label, showLabel = false, color, size, className = "" }) {
  const known = typeof value === "number";
  const pct = known ? Math.min(100, Math.max(0, Math.round(value))) : undefined;
  return (
    <div className={className}>
      {showLabel && (
        <div className="mb-1 flex justify-between gap-2 text-sm">
          <span>{label}</span>
          {known && <span className="text-ink-2 tabular-nums">{pct}%</span>}
        </div>
      )}
      <div
        role="progressbar"
        aria-label={label}
        aria-valuemin={0}
        aria-valuemax={100}
        aria-valuenow={pct}
        className={["progress", size && `progress-${size}`].filter(Boolean).join(" ")}
      >
        <div
          className={["progress-bar", color && `progress-bar-${color}`, !known && "progress-bar-indeterminate"]
            .filter(Boolean)
            .join(" ")}
          style={known ? { width: `${pct}%` } : undefined}
        />
      </div>
    </div>
  );
}
```

### components/Radio.jsx

```jsx
import { useId } from "react";
import Checkbox from "./Checkbox";

// Pick one of a few options. options: [{ value, label, hint?, disabled? }]. legend names the group (required).
// Uncontrolled: defaultValue="b". Controlled: value="b" with onChange. name is needed for a form.
// error shows under the group. Use Select instead when there are more than about 5 options.
export default function Radio({ legend, name, options, value, defaultValue, onChange, error, className = "" }) {
  const id = useId();
  return (
    <fieldset className={className} aria-invalid={error ? true : undefined} aria-describedby={error ? `${id}-error` : undefined}>
      <legend className="mb-1 text-sm font-semibold">{legend}</legend>
      {options.map((o) => (
        <Checkbox
          key={o.value}
          type="radio"
          name={name}
          value={o.value}
          label={o.label}
          hint={o.hint}
          disabled={o.disabled}
          onChange={onChange}
          {...(value !== undefined ? { checked: value === o.value } : { defaultChecked: defaultValue === o.value })}
        />
      ))}
      {error && (
        <p id={`${id}-error`} className="text-sm text-error">
          {error}
        </p>
      )}
    </fieldset>
  );
}
```

### components/ScanStep.jsx

```jsx
"use client";

import { useId, useRef, useState } from "react";

// onScan(value) may be async (e.g. a server action). The input clears and refocuses when it settles,
// so the next scan can start right away, even if onScan throws.
// label: "Scan barcode"; with step={2} it reads "Step 2 · Scan barcode".
// autoFocus: on by default, so a scanner can type right away. Turn it off when several steps share a page.
export default function ScanStep({ step, label, onScan, placeholder, autoFocus = true }) {
  const id = useId();
  const input = useRef(null);
  const [busy, setBusy] = useState(false);

  async function submit(e) {
    e.preventDefault();
    const value = input.current.value.trim();
    if (!value || busy) return;
    setBusy(true);
    try {
      await onScan?.(value);
    } finally {
      input.current.value = "";
      setBusy(false);
      input.current.focus();
    }
  }

  return (
    <form onSubmit={submit}>
      <label htmlFor={id} className="mb-2 block text-sm font-semibold">
        {step ? `Step ${step} · ${label}` : label}
      </label>
      <input
        ref={input}
        id={id}
        type="text"
        autoFocus={autoFocus}
        autoComplete="off"
        autoCapitalize="off"
        spellCheck={false}
        enterKeyHint="go"
        readOnly={busy}
        placeholder={placeholder}
        className="w-full rounded-md border border-scan bg-white px-4 py-3.5 text-lg focus:border-scan-focus focus:ring-4 focus:ring-scan-ring focus:outline-none"
      />
    </form>
  );
}
```

### components/Search.jsx

```jsx
"use client";

import { useId, useRef, useState } from "react";

// A search field with a magnifier and a clear button. Enter searches.
// label is the accessible name and is hidden from view (the magnifier and placeholder say what it is), like "Search orders".
// Two ways to use it. Server: action="/orders" and name="q" make a normal GET form, and the page reads ?q=. No JavaScript needed.
// Client: onSearch(text) runs on Enter and on clear. onChange(text) runs on every keystroke, for filtering a list as you type.
// Pass value (with onChange) when you need to clear it from outside, like a "Clear search" button elsewhere.
export default function Search({ label = "Search", placeholder = "Search", name = "q", value, defaultValue = "", action, onSearch, onChange, className = "" }) {
  const id = useId();
  const input = useRef(null);
  const [inner, setInner] = useState(defaultValue);
  const text = value ?? inner;

  function change(next) {
    setInner(next);
    onChange?.(next);
  }

  function clear() {
    change("");
    onSearch?.("");
    input.current.focus();
  }

  return (
    <form
      role="search"
      action={action}
      onSubmit={(e) => {
        if (onSearch) {
          e.preventDefault();
          onSearch(text.trim());
        }
      }}
      className={`relative ${className}`}
    >
      <label htmlFor={id} className="sr-only">
        {label}
      </label>
      <svg aria-hidden="true" viewBox="0 0 24 24" className="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-ink-2" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round">
        <circle cx="11" cy="11" r="7" />
        <path d="m20 20-4-4" />
      </svg>
      <input
        ref={input}
        id={id}
        type="search"
        name={name}
        value={text}
        placeholder={placeholder}
        enterKeyHint="search"
        autoComplete="off"
        onChange={(e) => change(e.target.value)}
        onKeyDown={(e) => e.key === "Escape" && text && (e.preventDefault(), clear())}
        className="input pr-11 pl-10 [&::-webkit-search-cancel-button]:hidden"
      />
      {text && (
        <button
          type="button"
          aria-label="Clear search"
          onClick={clear}
          className="absolute top-0 right-0 flex size-11 cursor-pointer items-center justify-center rounded-md text-ink-2 hover:text-ink"
        >
          <svg aria-hidden="true" viewBox="0 0 24 24" className="size-5" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round">
            <path d="M6 6l12 12M18 6 6 18" />
          </svg>
        </button>
      )}
    </form>
  );
}
```

### components/Select.jsx

```jsx
import { useId } from "react";

// A native select with a label, an optional hint and an error message. Pass <option>s as children.
// label is required: it is the accessible name. error replaces the hint and marks the field invalid.
// placeholder adds a first option that cannot be picked again.
export default function Select({ label, hint, error, placeholder, className = "", children, ...props }) {
  const id = useId();
  const note = error ?? hint;
  const uncontrolled = props.value === undefined && props.defaultValue === undefined;
  return (
    <div className={className}>
      <label htmlFor={id} className="mb-1 block text-sm font-semibold">
        {label}
      </label>
      <select
        id={id}
        aria-invalid={error ? true : undefined}
        aria-describedby={note ? `${id}-note` : undefined}
        className={error ? "select select-error" : "select"}
        {...(placeholder && uncontrolled ? { defaultValue: "" } : {})}
        {...props}
      >
        {placeholder && (
          <option value="" disabled>
            {placeholder}
          </option>
        )}
        {children}
      </select>
      {note && (
        <p id={`${id}-note`} className={`mt-1 text-sm ${error ? "text-error" : "text-ink-2"}`}>
          {note}
        </p>
      )}
    </div>
  );
}
```

### components/Sidebar.jsx

```jsx
import Link from "next/link";

// A vertical list of links, for moving between the sections of an app. Put it in the sidebar slot of Layout.
// sections: [{ title?, items: [{ label, href, icon?, badge? }] }]. active: the href of the current page.
// icon is a small svg (size-5). badge is a node, usually <Badge count={3} />, shown at the right.
export default function Sidebar({ sections, active, label = "Sidebar" }) {
  return (
    <nav aria-label={label} className="flex flex-col gap-6">
      {sections.map((section, i) => (
        <div key={section.title ?? i}>
          {section.title && <p className="mb-1 px-3 text-xs font-semibold text-ink-2">{section.title}</p>}
          <ul className="flex flex-col gap-0.5">
            {section.items.map((item) => (
              <li key={item.href}>
                <Link
                  href={item.href}
                  aria-current={item.href === active ? "page" : undefined}
                  className="flex min-h-11 items-center gap-3 rounded-r-md border-l-2 border-transparent px-3 text-sm hover:bg-hover aria-[current=page]:border-ink aria-[current=page]:bg-hover aria-[current=page]:font-semibold"
                >
                  {item.icon && <span className="shrink-0 text-ink-2">{item.icon}</span>}
                  {item.label}
                  {item.badge && <span className="ml-auto">{item.badge}</span>}
                </Link>
              </li>
            ))}
          </ul>
        </div>
      ))}
    </nav>
  );
}
```

### components/Skeleton.jsx

```jsx
// A gray placeholder shown where content will appear, so the page does not jump when it arrives.
// Size it with className: <Skeleton className="h-24 w-full" />. circle: round, for an avatar.
// lines={3}: that many bars of text, the last one shorter.
// label: what a screen reader hears, like "Loading orders". Set it on ONE skeleton, or on the group's wrapper, not on every piece.
// The pulse stops for people who ask their device to reduce motion.
const FILL = "animate-pulse bg-hairline motion-reduce:animate-none";

export default function Skeleton({ lines, circle = false, label, className = "" }) {
  const shape = (
    lines ? (
      <div aria-hidden="true" className={`flex flex-col gap-2 ${className}`}>
        {Array.from({ length: lines }, (_, i) => (
          <div key={i} className={`h-4 rounded-md ${FILL} ${i === lines - 1 && lines > 1 ? "w-2/3" : "w-full"}`} />
        ))}
      </div>
    ) : (
      <div aria-hidden="true" className={`${circle ? "rounded-full" : "rounded-md"} ${FILL} ${className}`} />
    )
  );
  if (!label) return shape;
  return (
    <div role="status">
      <span className="sr-only">{label}</span>
      {shape}
    </div>
  );
}
```

### components/Stepper.jsx

```jsx
// Shows which step of a process you are on: 1 Scan, 2 Pack, 3 Done.
// steps: [{ label, hint? }]. current: the step you are on, starting at 1. Past the last step means everything is done.
// Phone: a vertical list. From sm: a horizontal row. It only shows progress, so put your own Back / Next buttons below it.
const Check = () => (
  <svg aria-hidden="true" viewBox="0 0 16 16" className="size-4" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
    <path d="m3 8.5 3.5 3.5L13 4.5" />
  </svg>
);

export default function Stepper({ steps, current }) {
  return (
    <ol aria-label="Progress" className="flex flex-col sm:flex-row">
      {steps.map((step, i) => {
        const n = i + 1;
        const state = n < current ? "done" : n === current ? "current" : "todo";
        const last = n === steps.length;
        const circle = {
          done: "bg-running text-white",
          current: "bg-ink text-white",
          todo: "border border-control bg-white text-ink-2",
        }[state];
        return (
          <li key={step.label} aria-current={state === "current" ? "step" : undefined} className="flex gap-3 sm:flex-1 sm:flex-col sm:gap-2">
            <div className="flex flex-col items-center sm:flex-row">
              <span className={`flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold ${circle}`}>
                {state === "done" ? <Check /> : n}
              </span>
              {!last && (
                <span aria-hidden="true" className={`my-1 min-h-6 w-0.5 flex-1 sm:mx-2 sm:my-0 sm:h-0.5 sm:min-h-0 sm:w-auto ${n < current ? "bg-running" : "bg-control"}`} />
              )}
            </div>
            <div className={`pt-1 ${last ? "" : "pb-6 sm:pb-0"}`}>
              <p className="text-sm font-semibold">
                <span className="sr-only">{state === "done" ? "Done: " : state === "current" ? "Current step: " : "Not started: "}</span>
                {step.label}
              </p>
              {step.hint && <p className="text-xs text-ink-2">{step.hint}</p>}
            </div>
          </li>
        );
      })}
    </ol>
  );
}
```

### components/Switch.jsx

```jsx
import { useId } from "react";

// An on/off setting that takes effect right away (use Checkbox when the choice waits for a Save button).
// A native checkbox with role="switch", so it works with a form, the keyboard (Space), and screen readers.
// label is required. hint is small help text. Other props (name, checked, defaultChecked, onChange, disabled) go to the input.
export default function Switch({ label, hint, className = "", ...props }) {
  const id = useId();
  return (
    <label
      htmlFor={id}
      className={`flex min-h-11 cursor-pointer items-start gap-3 py-2.5 has-disabled:cursor-not-allowed has-disabled:opacity-40 ${className}`}
    >
      <input
        id={id}
        type="checkbox"
        role="switch"
        aria-describedby={hint ? `${id}-hint` : undefined}
        className="switch"
        {...props}
      />
      <span className="text-sm">
        {label}
        {hint && (
          <span id={`${id}-hint`} className="block text-xs text-ink-2">
            {hint}
          </span>
        )}
      </span>
    </label>
  );
}
```

### components/Table.jsx

```jsx
const nf = new Intl.NumberFormat("en-US");

// columns: [{ key, label, numeric?, wrap? }]. Numeric cells are right-aligned, tabular-nums, comma-formatted.
// wrap: let long text in that column break onto several lines (otherwise cells stay on one line and the table scrolls inside itself).
// Cells may also be nodes (e.g. <Chip />); only numbers get formatted.
// The wrapper scrolls inside itself so the page never scrolls sideways.
// empty: shown under the header when rows is empty, like <EmptyState title="No orders" />.
export default function Table({ columns, rows, caption, empty }) {
  return (
    <div className="overflow-x-auto">
      <table className="w-full text-sm">
        {caption && <caption className="sr-only">{caption}</caption>}
        <thead>
          <tr>
            {columns.map((c) => (
              <th
                key={c.key}
                scope="col"
                className={`px-2 py-2 text-xs font-normal whitespace-nowrap text-ink-2 ${
                  c.numeric ? "text-right" : "text-left"
                }`}
              >
                {c.label}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rows.map((row, i) => (
            <tr key={row.id ?? i} className="border-t border-hairline">
              {columns.map((c) => (
                <td
                  key={c.key}
                  className={`px-2 py-2.5 align-top ${c.wrap ? "min-w-48" : "whitespace-nowrap"} ${c.numeric ? "text-right tabular-nums" : ""}`}
                >
                  {c.numeric && typeof row[c.key] === "number" ? nf.format(row[c.key]) : row[c.key]}
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
      {rows.length === 0 && empty}
    </div>
  );
}
```

### components/Tabs.jsx

```jsx
"use client";

import { useId, useState } from "react";

const nf = new Intl.NumberFormat("en-US");

// tabs: [{ label, count?, content }]. Arrow keys, Home and End move and select.
export default function Tabs({ tabs, label, defaultIndex = 0 }) {
  const base = useId();
  const [active, setActive] = useState(defaultIndex);

  function onKeyDown(e) {
    const last = tabs.length - 1;
    const next = {
      ArrowRight: active === last ? 0 : active + 1,
      ArrowLeft: active === 0 ? last : active - 1,
      Home: 0,
      End: last,
    }[e.key];
    if (next === undefined) return;
    e.preventDefault();
    setActive(next);
    e.currentTarget.ownerDocument.getElementById(`${base}-tab-${next}`).focus();
  }

  return (
    <div>
      <div role="tablist" aria-label={label} onKeyDown={onKeyDown} className="flex flex-wrap gap-2">
        {tabs.map((tab, i) => (
          <button
            key={tab.label}
            type="button"
            role="tab"
            id={`${base}-tab-${i}`}
            aria-selected={i === active}
            aria-controls={`${base}-panel`}
            tabIndex={i === active ? 0 : -1}
            onClick={() => setActive(i)}
            className="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full border border-control bg-white px-4 text-sm hover:bg-hover aria-selected:border-black aria-selected:font-semibold"
          >
            {tab.label}
            {tab.count != null && (
              <span className="rounded-full bg-hover px-1.5 text-xs tabular-nums">{nf.format(tab.count)}</span>
            )}
          </button>
        ))}
      </div>
      <div
        role="tabpanel"
        id={`${base}-panel`}
        aria-labelledby={`${base}-tab-${active}`}
        tabIndex={0}
        className="mt-3"
      >
        {tabs[active]?.content}
      </div>
    </div>
  );
}
```

### components/TagInput.jsx

```jsx
"use client";

import { useId, useRef, useState } from "react";

// A field where you type words and each one becomes a tag: "pump", "tube", "line 2".
// Enter or comma adds, Backspace on an empty field removes the last tag, the X removes one. Duplicates are ignored.
// Text that is still in the field when you leave it is added too, so nothing is lost when you tap Save.
// Uncontrolled: defaultValue={["a"]}. Controlled: value={tags} onChange={setTags}. name makes one hidden field per tag for a <form>.
// label is required. hint and error work like Input. shortcut: the X is 24px, smaller than the usual 44px, to keep tags compact.
export default function TagInput({ label, hint, error, placeholder = "Add a tag", name, value, defaultValue = [], onChange, className = "" }) {
  const id = useId();
  const input = useRef(null);
  const [inner, setInner] = useState(defaultValue);
  const [message, setMessage] = useState("");
  const tags = value ?? inner;
  const note = error ?? hint ?? "Press Enter or comma to add each one";

  function set(next, said) {
    if (value === undefined) setInner(next);
    onChange?.(next);
    setMessage(said);
  }

  function add(raw) {
    const next = [...tags];
    for (const word of raw.split(/[,\n]/).map((w) => w.trim()).filter(Boolean)) {
      if (!next.some((t) => t.toLowerCase() === word.toLowerCase())) next.push(word);
    }
    if (next.length > tags.length) set(next, `Added ${next.slice(tags.length).join(", ")}`);
    else if (raw.trim()) setMessage("Already added");
    input.current.value = "";
  }

  function remove(i) {
    set(tags.filter((_, j) => j !== i), `Removed ${tags[i]}`);
    input.current.focus();
  }

  function onKeyDown(e) {
    if (e.key === "Enter" || e.key === ",") {
      e.preventDefault(); // Enter must not submit a surrounding form
      add(e.currentTarget.value);
    } else if (e.key === "Backspace" && !e.currentTarget.value && tags.length) {
      remove(tags.length - 1);
    }
  }

  return (
    <div className={className}>
      <label htmlFor={id} className="mb-1 block text-sm font-semibold">
        {label}
      </label>
      <div
        onClick={() => input.current.focus()}
        className={`flex min-h-11 cursor-text flex-wrap items-center gap-1.5 rounded-md border bg-white px-2 py-1.5 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-focus ${error ? "border-error" : "border-control"}`}
      >
        {tags.map((tag, i) => (
          <span key={tag} className="chip chip-neutral gap-1 py-1 pr-1 pl-2.5 text-sm">
            {tag}
            <button
              type="button"
              aria-label={`Remove ${tag}`}
              onClick={() => remove(i)}
              className="flex size-6 cursor-pointer items-center justify-center rounded-full hover:bg-black/10"
            >
              <svg aria-hidden="true" viewBox="0 0 24 24" className="size-3.5" fill="none" stroke="currentColor" strokeWidth="3" strokeLinecap="round">
                <path d="M6 6l12 12M18 6 6 18" />
              </svg>
            </button>
          </span>
        ))}
        <input
          ref={input}
          id={id}
          type="text"
          autoComplete="off"
          placeholder={tags.length ? "" : placeholder}
          aria-invalid={error ? true : undefined}
          aria-describedby={`${id}-note`}
          onKeyDown={onKeyDown}
          onBlur={(e) => add(e.currentTarget.value)}
          onPaste={(e) => {
            const text = e.clipboardData.getData("text");
            if (/[,\n]/.test(text)) {
              e.preventDefault();
              add(text);
            }
          }}
          className="min-h-8 min-w-24 flex-1 bg-transparent px-1 text-base outline-none placeholder:text-ink-2 focus-visible:outline-none sm:text-sm"
        />
      </div>
      <p id={`${id}-note`} className={`mt-1 text-sm ${error ? "text-error" : "text-ink-2"}`}>
        {note}
      </p>
      <p role="status" className="sr-only">
        {message}
      </p>
      {name && tags.map((t) => <input key={t} type="hidden" name={name} value={t} />)}
    </div>
  );
}
```

### components/Textarea.jsx

```jsx
import Input from "./Input";

// A multi-line text field. Same props as Input; rows sets the starting height (default 4). The person can drag it taller.
export default function Textarea({ rows = 4, ...props }) {
  return <Input as="textarea" rows={rows} {...props} />;
}
```

### components/Toast.jsx

```jsx
"use client";

import { createContext, useCallback, useContext, useEffect, useRef, useState } from "react";

// Wrap your app once in <ToastProvider>, then call const toast = useToast(); toast("Saved").
// toast(message, { variant, duration }). variant: "success" (default) | "error" | "warning" | "info" | "violet".
// duration in ms. Errors stay until closed. Everything else closes after 5 seconds, or sooner with the X.
const ToastContext = createContext(null);

export function useToast() {
  const toast = useContext(ToastContext);
  if (!toast) throw new Error("useToast must be used inside <ToastProvider>");
  return toast;
}

export function ToastProvider({ children }) {
  const [items, setItems] = useState([]);
  const nextId = useRef(0);
  const timers = useRef(new Map());

  const dismiss = useCallback((id) => {
    clearTimeout(timers.current.get(id));
    timers.current.delete(id);
    setItems((list) => list.filter((t) => t.id !== id));
  }, []);

  const toast = useCallback(
    (message, { variant = "success", duration = variant === "error" ? 0 : 5000 } = {}) => {
      const id = nextId.current++;
      setItems((list) => [...list.slice(-3), { id, message, variant }]); // keep at most 4 on screen
      if (duration > 0) timers.current.set(id, setTimeout(() => dismiss(id), duration));
    },
    [dismiss],
  );

  useEffect(() => {
    const t = timers.current;
    return () => t.forEach(clearTimeout);
  }, []);

  return (
    <ToastContext.Provider value={toast}>
      {children}
      <div
        role="region"
        aria-label="Notifications"
        className="pointer-events-none fixed inset-x-4 bottom-4 z-50 flex flex-col gap-2 sm:left-auto sm:w-96"
      >
        {items.map((t) => (
          <div
            key={t.id}
            role={t.variant === "error" ? "alert" : "status"}
            className={`banner banner-${t.variant} pointer-events-auto flex items-start justify-between gap-2 py-0 pr-1`}
          >
            <p className="py-3">{t.message}</p>
            <button
              type="button"
              aria-label="Close notification"
              onClick={() => dismiss(t.id)}
              className="flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-md hover:bg-black/5"
            >
              <svg aria-hidden="true" viewBox="0 0 24 24" className="size-5" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round">
                <path d="M6 6l12 12M18 6 6 18" />
              </svg>
            </button>
          </div>
        ))}
      </div>
    </ToastContext.Provider>
  );
}
```

### components/Tooltip.jsx

```jsx
"use client";

import { useEffect, useId, useRef, useState } from "react";

// A small hint for one element. Pass exactly one child (a button or a link). It shows on hover and on keyboard focus,
// and Escape hides it. Only for extra help: an icon-only button still needs its own aria-label.
// text: the hint. placement: "top" (default) | "bottom". align: "center" (default) | "start" | "end".
// shortcut: near a screen edge the centered tooltip can be cut off. Use align="start" or "end" there.
const PLACEMENT = { top: "bottom-full pb-1", bottom: "top-full pt-1" };
const ALIGN = { center: "left-1/2 -translate-x-1/2", start: "left-0", end: "right-0" };

export default function Tooltip({ text, placement = "top", align = "center", children }) {
  const id = useId();
  const root = useRef(null);
  const [open, setOpen] = useState(false);
  // Link the tooltip to the child. Done in the DOM, because a child that comes from a server component cannot be cloned.
  useEffect(() => root.current.firstElementChild.setAttribute("aria-describedby", id), [id]);
  return (
    <span
      ref={root}
      className="relative inline-flex"
      onMouseEnter={() => setOpen(true)}
      onMouseLeave={() => setOpen(false)}
      onFocus={() => setOpen(true)}
      onBlur={() => setOpen(false)}
      onKeyDown={(e) => e.key === "Escape" && open && (e.stopPropagation(), setOpen(false))}
    >
      {children}
      <span id={id} role="tooltip" className={`absolute z-20 ${PLACEMENT[placement]} ${ALIGN[align]} ${open ? "block" : "hidden"}`}>
        <span className="block w-max max-w-[min(16rem,calc(100vw-2rem))] rounded-md bg-ink px-2 py-1 text-xs text-white">{text}</span>
      </span>
    </span>
  );
}
```
