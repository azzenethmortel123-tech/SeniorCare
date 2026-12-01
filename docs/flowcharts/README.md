# OSCA SeniorCare flowcharts

One Mermaid flowchart per role, plus an overview of how the roles connect.

| File | Role |
|---|---|
| `00-overview.mmd` | All roles: registration, services, quarterly pension, records, help desk |
| `01-senior.mmd` | Senior citizen (public site and senior portal) |
| `02-barangay-admin.mmd` | Barangay Admin |
| `03-encoder.mmd` | Encoder |
| `04-head-admin.mmd` | OSCA Head Admin |
| `05-staff.mmd` | Staff |
| `06-federation-president.mmd` | Federation President |
| `07-mswdo-president.mmd` | MSWDO President |
| `08-lgu-admin.mmd` | LGU Roster Officer |
| `09-treasurer.mmd` | Treasurer's Office |
| `10-support-agent.mmd` | Support Agent |
| `11-system-admin.mmd` | System Admin |

Each chart comes in two forms: `.drawio` (open and edit in draw.io) and `.mmd` (Mermaid code).

## Paste into draw.io (no upload)

`ALL-ROLES.drawio` holds every chart, one page per role. It is plain text (XML) you can paste:

1. Open `ALL-ROLES.drawio` as text (VS Code: right-click > Open With > Text Editor), Ctrl+A, Ctrl+C.
2. Open https://app.diagrams.net > Create New Diagram > Blank Diagram > Create.
3. Menu **Extras > Edit Diagram**.
4. In the box: Ctrl+A, then Ctrl+V (paste), then **OK**.
5. The pages appear at the bottom (00 Overview to 11 System Admin), already arranged.

One role only: do the same with that role's `.drawio` file.

## draw.io (already arranged, editable)

1. Open https://app.diagrams.net in the browser (or the draw.io desktop app).
2. If asked where to save, choose **Device** (or Decide later).
3. **File > Open from > Device**, pick a `.drawio` file from this folder. Or drag the file onto the draw.io page.
4. The chart opens already arranged. Press **Ctrl+Shift+H** (View > Fit) to see the whole chart.
5. Export: **File > Export as > PNG** (or PDF/SVG). Tick **Transparent background** off, set **Zoom 200%** for a sharp image, then Export.
6. To put several roles in one file, one role per page: click **+** at the bottom (new page), then **File > Import from > Device** and pick the next `.drawio`.

Arrows follow the same route as the Mermaid layout, so nothing needs to be moved.
The dashboard of each admin role branches into its sidebar menu groups (green boxes), then the pages.

## How to view or export the Mermaid code

- **mermaid.live**: open https://mermaid.live, paste the content of a `.mmd` file, then export PNG, SVG or PDF.
- **draw.io / diagrams.net**: Arrange > Insert > Advanced > Mermaid, paste the code.
- **VS Code**: install a Mermaid preview extension and open the `.mmd` file.
- **Word / Docs**: export PNG or SVG from mermaid.live and insert it.

Shapes: dark green pill = start/end, white box = step or page, light green bold box = menu group, gold diamond = decision, hexagon = the Need help button.
