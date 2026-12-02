# DIU Research Society --- UI/UX Design Guide

## 1. Design Direction

The new DIU Research Society website should feel like a **modern
university research organization**, not a generic startup landing page.

The visual language should combine:

-   academic credibility
-   modern technology
-   student energy
-   research and innovation
-   clean university branding
-   trustworthy information architecture

The Daffodil International University identity uses blue and green
prominently, with white/light backgrounds and neutral supporting colors.
The DIU website also emphasizes research, innovation, events, students,
partners, and institutional credibility. The rebuilt DIURS site should
borrow the visual direction, not copy the DIU website layout.

------------------------------------------------------------------------

# 2. Brand Personality

The interface should communicate:

``` text
Research
Trust
Innovation
Academic Excellence
Collaboration
Student Community
Progress
```

Avoid making the design feel:

-   corporate banking
-   overly futuristic
-   childish
-   overly colorful
-   AI-generated
-   template-like

------------------------------------------------------------------------

# 3. Color System

Use a DIU-inspired blue + green system.

Recommended design tokens:

``` text
Primary Blue
#0B5CAD

Deep Blue
#073B73

Primary Green
#39A935

Deep Green
#187A36

Light Green
#EAF7EE

Light Blue
#EAF4FF

White
#FFFFFF

Background
#F7F9FB

Surface
#FFFFFF

Text
#172033

Muted Text
#667085

Border
#E5E7EB

Dark Section
#071C2F
```

The exact colors should be adjustable through CSS variables.

Do not create a rainbow palette.

Use blue and green as the recognizable identity colors.

------------------------------------------------------------------------

# 4. Typography

The website needs a professional, highly readable font system.

Recommended:

### Primary

Inter

Use for:

-   navigation
-   body
-   buttons
-   cards
-   dashboard
-   forms

### Display option

Plus Jakarta Sans or Manrope

Use selectively for:

-   hero headline
-   large section titles
-   important statistics

Do not use five or six different fonts.

Recommended hierarchy:

``` text
Hero:
56–76px desktop
40–48px tablet
34–40px mobile

H1:
48–64px

H2:
36–48px

H3:
24–30px

Body:
16–18px

Small:
13–14px
```

Use comfortable line-height.

------------------------------------------------------------------------

# 5. Layout System

Use a consistent content width.

Recommended:

``` text
max-width: 1280px
```

For very wide screens:

``` text
max-width: 1400px
```

Horizontal padding:

``` text
Mobile: 20px
Tablet: 32px
Desktop: 48px
Large: 64px
```

Avoid full-width text blocks.

------------------------------------------------------------------------

# 6. Spacing System

Use a consistent spacing scale.

Example:

``` text
4
8
12
16
20
24
32
40
48
64
80
96
120
```

Typical section spacing:

``` text
Mobile: 64–80px
Desktop: 96–120px
```

------------------------------------------------------------------------

# 7. Global Navigation UX

The navbar must be identical on every public page.

## Desktop

Current navigation structure:

``` text
[DIURS Logo]   Home  About  Advisory Body ▾  Executive Committee  Events  Contact   [Student Portal]
                         ├─ Founder & Advisor
                         ├─ Convener
                         └─ Advisory Panel
```

Founder & Advisor, Convener and Advisory Panel each open a dedicated page.
Do not use a Chief Advisor entry in the Advisory Body menu.

Behavior:

-   sticky
-   white background or translucent white
-   slight border
-   subtle shadow on scroll
-   active page highlighted
-   CTA clearly visible

The navigation should never become overcrowded.

If more pages are introduced later, use a dropdown instead of shrinking
every item.

## Mobile

Use:

``` text
[Logo]                         [Menu]
```

Menu opens into a full-width panel.

Each item should have:

-   minimum 44px touch area
-   clear spacing
-   visible active state

------------------------------------------------------------------------

# 8. Homepage UX

## Section 1 --- Hero

The hero should immediately answer:

**What is DIURS?**

Suggested hierarchy:

``` text
Small eyebrow:
DAFFODIL INTERNATIONAL UNIVERSITY

Large heading:
Research. Learn. Collaborate. Create Impact.

Short description:
Daffodil International University Research Society...

[Explore DIURS] [Join DIURS]
```

Visual direction:

-   large editorial image or research/event image
-   blue/green visual accents
-   subtle abstract research-inspired shapes
-   strong whitespace

Avoid a giant wall of text.

------------------------------------------------------------------------

# 9. Welcome / Introduction

Keep the existing DIURS message.

The current site introduces DIURS as an organization committed to making
research engaging and accessible for students and nurturing future
scholars and innovators.

The redesigned section should use:

``` text
Left:
section label
heading
short paragraph
CTA

Right:
large image/card
small floating statistic or visual detail
```

The design should make the existing content easier to scan without
changing its meaning.

------------------------------------------------------------------------

# 10. Objectives Section

The existing site highlights four major objectives:

1.  Promote a Research Culture
2.  Facilitate Student-Teacher Collaboration
3.  Organize Workshops and Seminars
4.  Conduct Meaningful Research

Use four cards.

Recommended card layout:

``` text
01
Icon

Promote a Research Culture

Short description

→ Explore
```

Hover:

-   card moves upward 3--5px
-   icon container changes slightly
-   arrow moves 4px
-   border becomes more visible

Do not use dramatic card rotations.

------------------------------------------------------------------------

# 11. Upcoming Event

This should be one of the most visually important homepage sections.

Layout:

``` text
Large event image
      +
Event information
      +
Date/time/venue
      +
Register button
```

If there is no upcoming event:

``` text
No upcoming events at the moment.
Follow DIURS for the next announcement.
```

Do not leave a broken empty card.

------------------------------------------------------------------------

# 12. Research / Impact Section

Add a new section to give the site more institutional depth.

Possible content:

``` text
Research Starts With Curiosity

DIURS helps students move from classroom learning
toward practical research, collaboration and academic growth.

[Learn About Our Research]
```

Optional statistics:

``` text
Workshops
Events
Members
Collaborations
```

Only display statistics that have real data.

Never use fake numbers for visual decoration.

------------------------------------------------------------------------

# 13. Partners Section

This is a major new component.

## Visual concept

A clean section:

``` text
Trusted Partners

Organizations that collaborate with DIURS

--------------------------------------------

Logo  Logo  Logo  Logo  Logo  Logo  Logo
        ← continuous movement →
--------------------------------------------
```

The logos should appear inside a single horizontal row.

## Animation

Default:

-   slow continuous movement
-   linear timing
-   no sudden jump
-   seamless loop

Example conceptual behavior:

``` text
[Logo A][Logo B][Logo C][Logo D][Logo E]
        → → → → → → → →
[Logo A][Logo B][Logo C][Logo D][Logo E]
```

The sequence should be duplicated in code so the movement can loop
seamlessly.

## Hover

When the user hovers over the partner area:

``` text
animation = paused
```

The logos remain in one line.

The hovered logo may:

-   increase opacity
-   slightly scale
-   show its name
-   show a small tooltip

If the partner has a website URL, clicking the logo should open it.

## Future-proofing

The frontend must read partner data from the database/API.

Therefore:

``` text
Add logo in dashboard
        ↓
Database
        ↓
Homepage query
        ↓
Partner component
        ↓
Logo automatically appears
```

No manual frontend change.

------------------------------------------------------------------------

# 14. Gallery Section

Use a modern editorial grid instead of a generic equal-size gallery.

Possible layout:

``` text
[Large Image] [Small] [Small]
[Small]       [Large Image]
```

On mobile:

``` text
[Image]
[Image]
[Image]
```

Use:

-   lazy loading
-   rounded corners
-   lightbox
-   subtle hover zoom

Do not make every image heavily animated.

------------------------------------------------------------------------

# 15. Join DIURS CTA

The homepage should end with a strong but simple CTA.

Example structure:

``` text
Ready to explore research beyond the classroom?

Join a community of students who learn,
collaborate and build meaningful research experiences.

[Join DIURS]
```

Use the primary blue/green brand system.

------------------------------------------------------------------------

# 16. Footer UX

The footer should feel institutional.

Structure:

### Column 1

Logo + description

### Column 2

Quick Links

### Column 3

Research

### Column 4

Contact

### Bottom

Social icons + copyright + legal links

Use a dark blue footer with white text and controlled green accents.

Do not use a giant footer with dozens of unrelated links.

------------------------------------------------------------------------

# 17. About Page

The About page should feel editorial and academic.

Suggested flow:

``` text
Hero
↓
Who We Are
↓
How DIURS Was Established
↓
Mission
↓
Vision
↓
What We Do
↓
Research Culture
↓
CTA
```

Use large section headings and short paragraphs.

Avoid putting everything into one long text block.

------------------------------------------------------------------------

# 18. Events UX

Events page should have filtering.

Possible filters:

``` text
All
Upcoming
Workshops
Seminars
Conferences
Past
```

Cards should display:

``` text
Image
Date
Category
Title
Short description
View Details →
```

Event details page:

``` text
Hero image
Event title
Date
Time
Venue
Description
Speakers
Organizer
Collaborators
Registration CTA
Related events
```

------------------------------------------------------------------------

# 19. Team UX

Use clean profile cards.

Card:

``` text
[Photo]

Name
Designation
Department

LinkedIn / Facebook / Email
```

Group members by:

``` text
Advising Panel
Executive Committee
Other Teams
```

Avoid excessive biographies on the main grid.

Use a detail modal/page if a full bio is needed.

------------------------------------------------------------------------

# 20. Contact UX

Keep the contact page simple.

Two-column desktop layout:

``` text
Contact information       Contact form
```

Form fields:

``` text
Name
Email
Subject
Message
[Send Message]
```

Mobile:

``` text
Contact information
↓
Form
↓
Map / location
```

Use clear validation and success/error states.

------------------------------------------------------------------------

# 21. Dashboard UX

The admin dashboard should not visually copy the public site exactly.

Use a functional SaaS-style admin interface.

Layout:

``` text
Sidebar
---------------------------------
Dashboard
Partners
Events
Gallery
Team
Notices
Pages
Media
Settings

                Main content
```

Desktop:

-   fixed sidebar
-   top bar
-   content area

Mobile:

-   sidebar becomes drawer
-   top bar contains menu button
-   tables become cards or horizontal-scroll containers

------------------------------------------------------------------------

# 22. Dashboard Visual Language

Use:

``` text
White cards
Soft gray background
Blue primary actions
Green success states
Red destructive actions
Dark text
Subtle borders
```

Avoid:

-   excessive gradients
-   giant dashboard charts
-   glowing UI
-   glassmorphism everywhere

------------------------------------------------------------------------

# 23. Partner Management UI

Partner management screen:

``` text
Partners

[+ Add Partner]

Search partners...

-----------------------------------------------
Logo | Name | Website | Status | Order | Actions
-----------------------------------------------
```

Add Partner modal/page:

``` text
Partner Logo
[Upload / Drag & Drop]

Partner Name
[________________]

Website
[________________]

Status
[Active]

Display Order
[1]

[Cancel] [Save Partner]
```

Include image preview before saving.

------------------------------------------------------------------------

# 24. Animation System

The website should feel alive but calm.

## Page load

Use:

``` text
opacity: 0 → 1
translateY: 16px → 0
```

Duration:

``` text
600–800ms
```

## Scroll reveal

Sections enter as the user reaches them.

Recommended:

``` text
opacity
translateY
```

Do not animate every child separately unless there is a clear hierarchy.

## Stagger

For cards:

``` text
100–120ms
```

between each card.

Maximum:

``` text
4–6 staggered items
```

Long lists should not have long sequential animations.

------------------------------------------------------------------------

# 25. Motion Accessibility

Respect:

``` text
prefers-reduced-motion
```

When reduced motion is enabled:

-   remove scroll reveals
-   disable marquee animation
-   remove large transforms
-   keep content immediately visible

Never hide important content until an animation starts.

------------------------------------------------------------------------

# 26. Button Design

Primary button:

``` text
Blue background
White text
Rounded 8–10px
Medium/bold text
```

Secondary:

``` text
White/transparent
Blue text
Blue border
```

Green may be used for:

-   success
-   secondary CTA
-   research/impact accent

Buttons should have:

-   hover
-   focus
-   active
-   disabled states

Minimum touch target:

``` text
44 × 44px
```

------------------------------------------------------------------------

# 27. Cards

Card rules:

-   border radius: 12--20px depending on component
-   subtle border
-   minimal shadow
-   generous padding
-   strong title hierarchy

Do not use huge shadows.

Hover:

``` text
translateY(-3px)
shadow slightly stronger
```

------------------------------------------------------------------------

# 28. Image Style

Use authentic DIURS/DIU imagery whenever possible.

Preferred:

-   workshops
-   students
-   research
-   seminars
-   academic collaboration
-   campus
-   speakers
-   events

Avoid generic stock photos of:

-   random laptops
-   fake laboratories
-   people wearing lab coats without context
-   artificial AI-looking research scenes

Images should feel like a real university organization.

------------------------------------------------------------------------

# 29. Responsive Behavior

Design mobile-first.

## Mobile

``` text
1-column
large touch targets
shorter text
simplified navigation
horizontal scrolling where appropriate
```

## Tablet

``` text
2-column cards
larger gallery
more navigation space
```

## Desktop

``` text
12-column layout
large hero
2–4 column grids
generous whitespace
```

Never simply shrink the desktop layout.

Recompose it for mobile.

------------------------------------------------------------------------

# 30. Accessibility

Every page should have:

-   semantic headings
-   correct heading hierarchy
-   descriptive alt text
-   keyboard support
-   visible focus
-   accessible buttons
-   accessible forms
-   sufficient contrast
-   reduced-motion support

Images containing meaningful information must not use empty alt text.

Decorative images can use empty alt text.

------------------------------------------------------------------------

# 31. Microinteractions

Good microinteractions:

-   navbar changes after scroll
-   button arrow moves slightly
-   cards lift slightly
-   image zooms gently
-   partner marquee pauses
-   menu animates open/close
-   form success state appears smoothly
-   copy-to-clipboard feedback

Bad microinteractions:

-   spinning icons everywhere
-   bouncing cards
-   excessive particle effects
-   cursor-following effects
-   text constantly moving
-   loud hover animations

------------------------------------------------------------------------

# 32. Loading States

Use skeletons for content that genuinely loads asynchronously.

Examples:

``` text
Partner logo skeleton
Event card skeleton
Gallery skeleton
```

For normal server-rendered page loads, do not add an unnecessary
full-screen loader.

------------------------------------------------------------------------

# 33. Empty States

Every dynamic section needs an intentional empty state.

Example:

``` text
No upcoming events

We're preparing our next research activity.
Please check back soon.
```

For partners:

``` text
Our partner network is growing.
New collaborations will appear here soon.
```

Never show a broken blank space.

------------------------------------------------------------------------

# 34. Error States

Forms and dashboard actions should clearly explain errors.

Bad:

``` text
Error 500
```

Better:

``` text
Something went wrong.
Please try again. If the problem continues, contact the administrator.
```

Field errors should appear next to the affected field.

------------------------------------------------------------------------

# 35. UX Writing

Tone:

-   confident
-   academic
-   welcoming
-   concise
-   student-friendly

Avoid corporate buzzwords.

Prefer:

``` text
Explore Research
Join DIURS
View Events
Meet Our Team
Discover Our Partners
```

Avoid:

``` text
Unlock synergistic academic ecosystems
```

------------------------------------------------------------------------

# 36. Visual Consistency Rules

Every page must share:

-   same navbar
-   same footer
-   same container width
-   same typography
-   same button system
-   same border-radius system
-   same color tokens
-   same animation language
-   same spacing system

New pages should feel like part of the same product.

------------------------------------------------------------------------

# 37. Design Tokens

Create CSS variables for:

``` css
--color-primary
--color-primary-dark
--color-secondary
--color-secondary-dark
--color-background
--color-surface
--color-text
--color-muted
--color-border

--radius-sm
--radius-md
--radius-lg

--shadow-sm
--shadow-md

--container-width

--space-section
```

This allows the entire visual system to be updated without redesigning
every component.

------------------------------------------------------------------------

# 38. Final UX Principle

The design should make users think:

> "This is a serious university research organization with a modern
> digital presence."

Not:

> "This is a website template with animations."

The content, hierarchy, readability, accessibility, and speed are more
important than visual effects.

Use animation as a layer of polish over a strong information
architecture.

------------------------------------------------------------------------

# 39. Final Design Checklist

Before launch, verify:

### Branding

-   DIU-inspired blue/green palette
-   consistent logo usage
-   no random colors
-   consistent typography

### Layout

-   consistent navbar
-   consistent footer
-   correct spacing
-   strong hierarchy

### Responsive

-   mobile
-   tablet
-   desktop
-   large desktop

### Animation

-   smooth
-   short
-   purposeful
-   reduced-motion compatible

### Partners

-   dynamic
-   uploadable from dashboard
-   continuous marquee
-   hover pause
-   single-line layout
-   mobile compatible

### Accessibility

-   keyboard navigation
-   focus states
-   alt text
-   contrast
-   reduced motion

### UX

-   clear CTAs
-   readable content
-   useful empty states
-   useful loading states
-   no unnecessary visual effects
