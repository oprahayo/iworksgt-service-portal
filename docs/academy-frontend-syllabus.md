# iWorks Global Academy — Front-End Web Development

24 weeks · 72 two-hour virtual sessions · 144 guided hours · 72 suggested practice hours.

Part 1: Basic Coding & Frontend Web Development (modules 01–10). Part 2: Advanced Frontend Web Development (modules 11–17). Learners mark lessons complete after guided class and practice. No paid tools required.

## 01 · Introduction to web development (1 week)

### 01. How websites and the internet work
Learning outcome
A website is a collection of pages; a web application also lets people perform tasks. A browser requests resources from a server using HTTP or HTTPS. A domain is a human-readable address, DNS maps it to infrastructure, and hosting serves the files. Front-end means the interface running in the browser; back-end means server-side processing and data. HTML is structure, CSS appearance, JavaScript behavior.

Step 1: Instructor explanation and demonstration
Open a familiar website. Identify the address bar, navigation, content and a form. Open developer tools and observe one Network request; compare the response with the page.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Sketch browser → DNS/server → response → page. Identify three front-end features and two possible server-side tasks on a shop website.

Quick knowledge check
Question: Which technology describes the page structure?
Answer: HTML

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 02. Computer basics, files and developer setup
Learning outcome
A folder groups related files. Extensions such as .html, .css and .js describe file types. A text editor changes source code, while a browser interprets it. Save files as plain text with correct extensions; use lowercase names without spaces. VS Code is a useful editor; no paid software is needed. The terminal runs commands in the current directory.

Step 1: Instructor explanation and demonstration
Install or open VS Code and a browser. Create frontend-training, open the folder, create index.html, style.css and script.js. Explain cd and directory listing (ls or dir). Open index.html in the browser.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Create the three files independently, save them, locate the folder and reopen it in the editor. Show the difference between the source and browser output.

Quick knowledge check
Question: Which tool displays the rendered web page?
Answer: Browser

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 03. Your first web page
Learning outcome
HTML uses elements such as headings and paragraphs. Tags describe meaning; the document includes a doctype, html, head and body. The browser displays the body, while the title appears in the tab. Save and refresh after editing. A local file is not yet a publicly hosted website.

Step 1: Instructor explanation and demonstration
Type <!doctype html>, <html lang="en">, <head><meta charset="utf-8"><title>My first page</title></head>, and <body><h1>Hello, world!</h1><p>I am learning web development.</p></body>, then close html. Open it and change the heading.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Build an introduction page with your own heading, two paragraphs and a page title. Explain what happens when you save and refresh. Do not copy the trainer's personal details.

Quick knowledge check
Question: Where does the visible page content belong?
Answer: body

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

## 02 · HTML fundamentals (2 weeks)

### 04. HTML document structure and attributes
Learning outcome
Elements have opening and closing tags except void elements. Attributes add information, such as lang or id. Correct nesting creates a tree. Use a doctype and a viewport meta tag for mobile rendering; declare UTF-8.

Step 1: Instructor explanation and demonstration
Create a complete HTML document and deliberately misnest tags. Inspect the repaired DOM, then correct the source.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Build a valid document with lang, charset, viewport, title and one main heading.

Quick knowledge check
Question: Which attribute declares the document language?
Answer: lang

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/HTML

### 05. Text, headings and semantic meaning
Learning outcome
Heading levels describe hierarchy, not text size. Use paragraphs for prose, strong for importance, em for emphasis and lists for grouped items. Semantic HTML communicates structure to browsers and assistive tools.

Step 1: Instructor explanation and demonstration
Create a short article with h1, h2, p, strong and em. Compare semantic tags with arbitrary div elements.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Write a two-section article with one h1 and meaningful subheadings.

Quick knowledge check
Question: Why use h2 for a subsection?
Answer: To express document hierarchy

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/HTML

### 06. Links, images and file paths
Learning outcome
Anchors use href; images use src and meaningful alt text. Relative paths resolve from the current file, absolute URLs include a scheme and host. Decorative images can have empty alt text. Avoid hotlinking media without permission.

Step 1: Instructor explanation and demonstration
Create about.html and link it from index.html. Add a locally saved permitted image in images/. Test a broken path and repair it.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Build two linked pages and an image with suitable alt text.

Quick knowledge check
Question: What attribute identifies an anchor destination?
Answer: href

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/HTML

### 07. Lists, tables and structured content
Learning outcome
Use ul for unordered lists, ol for ordered steps, and dl for terms. Use tables for genuinely tabular data, with caption, th and scope where appropriate. Tables are not a page-layout technique.

Step 1: Instructor explanation and demonstration
Create a recipe list and a course timetable table with headers. Inspect keyboard navigation and structure.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Make a services price table and a list of booking steps.

Quick knowledge check
Question: When is a table appropriate?
Answer: For rows and columns of related data

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/HTML

### 08. Forms and input controls
Learning outcome
A form collects input; label associates a description with a control. Use appropriate types, required, name, select and textarea. GET can put values in the URL; POST sends data in the request body. HTML validation is not server-side security.

Step 1: Instructor explanation and demonstration
Build a name/email/message form with label for matching id. Test required and email validation. Prevent real submission during practice.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Create a contact form with accessible labels and appropriate input types; explain why a server is needed to receive messages.

Quick knowledge check
Question: What connects a label to a specific input?
Answer: Matching for and id

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/HTML

### 09. Semantic multi-page website
Learning outcome
Header, nav, main, article, section and footer help communicate page structure. Use consistent navigation and unique page titles. Validate the markup and test links; semantic elements do not automatically style a page.

Step 1: Instructor explanation and demonstration
Build home, about and contact pages with consistent semantic structure. Open all internal links.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Create a three-page unstyled business site with an accessible contact form and navigation.

Quick knowledge check
Question: Which element represents primary page content?
Answer: main

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/HTML

## 03 · CSS fundamentals (2 weeks)

### 10. CSS syntax and selectors
Learning outcome
CSS rules select elements and apply property:value declarations. Classes are reusable; IDs identify unique elements. External CSS links keep presentation separate from HTML. Inspect the applied rules in developer tools.

Step 1: Instructor explanation and demonstration
Link style.css with rel="stylesheet". Style h1, .card and a button. Disable a rule in Inspect Element.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Apply three selectors and explain which elements each matches.

Quick knowledge check
Question: What selects elements with class card?
Answer: .card

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/CSS

### 11. Cascade, specificity and inheritance
Learning outcome
When rules compete, origin, importance, cascade layers, specificity and source order affect the result. Some properties such as color inherit; margins generally do not. Prefer simple selectors and avoid unnecessary !important.

Step 1: Instructor explanation and demonstration
Give a paragraph competing element and class colors. Inspect the winning rule; then demonstrate inherited font-family.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Fix a conflicting style without !important and explain why it wins.

Quick knowledge check
Question: Which typically has higher specificity?
Answer: A class selector

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/CSS

### 12. Colors, typography and units
Learning outcome
Use hex, rgb or hsl colors; choose contrast for readable text. font-family, font-size, font-weight and line-height shape typography. rem relates to root font size; percentages depend on context; px is a CSS unit.

Step 1: Instructor explanation and demonstration
Style headings and paragraphs with a limited palette and rem sizes. Compare a cramped line-height with a comfortable one.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Create a small style guide with text hierarchy, three colors and consistent spacing.

Quick knowledge check
Question: What is rem relative to?
Answer: Root element font size

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/CSS

### 13. Box model and sizing
Learning outcome
Every element has content, padding, border and margin. border-box includes padding and border in specified width/height. max-width can prevent overly wide content. Margin separates boxes; padding is internal space.

Step 1: Instructor explanation and demonstration
Inspect a card with width, padding, border and margin. Toggle box-sizing and observe dimensions.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Create three cards with equal padding and consistent margins. Explain their box model.

Quick knowledge check
Question: Which property controls inner spacing?
Answer: padding

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/CSS

### 14. Display, positioning and overflow
Learning outcome
Block elements start on a new line; inline elements flow with text. Relative positioning offsets from normal position; absolute uses a containing block; fixed uses the viewport in typical cases; sticky follows scroll constraints. Overflow controls content outside its box.

Step 1: Instructor explanation and demonstration
Create an image badge inside a relative card and an absolute badge. Test overflow and sticky header behavior.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Build a card with a badge and a sticky section heading without obscuring text.

Quick knowledge check
Question: What establishes the common containing block for an absolute child?
Answer: A positioned ancestor

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/CSS

### 15. Backgrounds, borders and interaction states
Learning outcome
Backgrounds may be solid, gradients or images. Borders, radius and shadows distinguish surfaces. :hover, :focus-visible and :active indicate interaction; do not remove visible keyboard focus. Transitions interpolate compatible changes.

Step 1: Instructor explanation and demonstration
Style a button with hover and focus-visible, a rounded card and a gradient header. Respect reduced-motion preference.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Make a reusable button and card, then operate the button using keyboard navigation.

Quick knowledge check
Question: Which state helps show keyboard focus?
Answer: :focus-visible

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/CSS

## 04 · CSS layouts and responsive web design (2 weeks)

### 16. Flexbox foundations
Learning outcome
Flexbox arranges items along one main axis. Set display:flex, flex-direction, gap, justify-content and align-items. Wrapping allows items to move to the next line. flex-grow and shrink control distribution.

Step 1: Instructor explanation and demonstration
Create a navigation bar and a row of cards; switch from row to column and test gap.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Create a flexible header and centered card without absolute positioning.

Quick knowledge check
Question: Which property sets spacing between flex items?
Answer: gap

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/CSS

### 17. CSS Grid
Learning outcome
Grid controls rows and columns. Use grid-template-columns, fr units, repeat, minmax and gap. Grid is suitable for two-dimensional arrangements; Flexbox is often useful inside a grid item.

Step 1: Instructor explanation and demonstration
Build a three-column gallery and compare repeat(3,1fr) with repeat(auto-fit,minmax(180px,1fr)).

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Create a gallery that fits narrow and wide containers without overflow.

Quick knowledge check
Question: Which layout is designed for rows and columns together?
Answer: CSS Grid

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/CSS

### 18. Media queries and mobile-first design
Learning outcome
Start with narrow-screen styles and enhance at larger widths using min-width media queries. Breakpoints should reflect content needs, not specific phones. Include a viewport meta tag; avoid fixed-width layouts.

Step 1: Instructor explanation and demonstration
Make a one-column card list expand to two then three columns at chosen breakpoints. Use browser responsive mode.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Test at 320, 768 and 1280 CSS pixels and document the layout changes.

Quick knowledge check
Question: What is mobile-first CSS?
Answer: Base small-screen rules enhanced for wider screens

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/CSS

### 19. Responsive images and fluid sizing
Learning outcome
Use max-width:100%, height:auto and appropriate intrinsic dimensions to avoid overflow and layout shifts. srcset and sizes help browsers select image resources. object-fit controls cropping; clamp can make spacing or typography fluid.

Step 1: Instructor explanation and demonstration
Resize a hero image, compare cover and contain, and inspect image size in Network.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Make a hero and gallery responsive without distorted images.

Quick knowledge check
Question: Which declaration helps an image retain its proportions?
Answer: height:auto

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/CSS

### 20. Navigation and responsive page patterns
Learning outcome
Navigation must stay usable on narrow screens and with keyboard input. A button can control an expandable menu; state should be communicated with aria-expanded when interactive. Use readable spacing and avoid hiding important actions.

Step 1: Instructor explanation and demonstration
Build a responsive navigation layout with a simple wrap fallback. Sketch a mobile menu for later JavaScript enhancement.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Create header, hero, card section and footer that fit a phone screen.

Quick knowledge check
Question: Which is preferable for a menu toggle?
Answer: A real button

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/CSS

### 21. Responsive layout debugging
Learning outcome
Test actual content, long text and different viewport widths. Inspect computed dimensions, overflow and layout grids. Use min-width:0 on flex/grid children where necessary and avoid relying on horizontal scrolling.

Step 1: Instructor explanation and demonstration
Find and fix an overflowing card, a fixed-width image and an excessively long link.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Deliver a responsive landing page with no unexpected horizontal scroll.

Quick knowledge check
Question: What helps locate the cause of an overflow?
Answer: Inspect element dimensions in DevTools

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/CSS

## 05 · UI/UX and modern web design principles (1 week)

### 22. User needs, visual hierarchy and design brief
Learning outcome
UI is the interface; UX concerns how people experience using it. Start with a user goal, audience and task flow. Visual hierarchy uses size, contrast, placement and space to show importance.

Step 1: Instructor explanation and demonstration
Analyze a fictional business homepage; identify the main action and simplify its hierarchy.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Write a short brief for a local business with audience, goal, pages and primary call to action.

Quick knowledge check
Question: What should drive a design brief?
Answer: User needs and goals

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 23. Wireframes, typography and design systems
Learning outcome
Wireframes describe arrangement before polish. Use a consistent spacing scale, typography hierarchy, reusable components and a restrained palette. Figma or paper can support a simple mobile-first wireframe.

Step 1: Instructor explanation and demonstration
Sketch a homepage on paper or in Figma; define a button, card and input pattern.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Create mobile and desktop wireframes and a simple component style sheet.

Quick knowledge check
Question: What is a wireframe mainly for?
Answer: Planning structure and user flow

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 24. Accessible, usable interface design
Learning outcome
Readable contrast, descriptive labels, visible focus, meaningful heading order and comfortable targets improve usability. Color should not be the only state indicator. Use real content and test a user task.

Step 1: Instructor explanation and demonstration
Review a sample form for labels, contrast and focus. Ask a partner to find a service and contact link.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Revise a wireframe after a simple usability test and explain three improvements.

Quick knowledge check
Question: How should a required error be communicated?
Answer: Text and visible state, not color alone

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

## 06 · HTML and CSS website project (1 week)

### 25. Project planning and content
Learning outcome
Translate a brief into a sitemap, page sections, asset list and acceptance criteria. Scope a realistic small website. Use original or licensed media and fictional business details.

Step 1: Instructor explanation and demonstration
Plan a three-page service website and write acceptance criteria: navigation, responsive cards, form labels and readable content.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Submit sitemap, wireframe and organized project folders.

Quick knowledge check
Question: Why define acceptance criteria?
Answer: To verify the finished work

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 26. Build and refine the website
Learning outcome
Create semantic pages, shared CSS, responsive layouts and consistent reusable styles. Separate structure from appearance and inspect each section as it is built.

Step 1: Instructor explanation and demonstration
Implement a header, hero, services grid and contact page with flexbox/grid.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Complete the site and demonstrate mobile and desktop navigation.

Quick knowledge check
Question: Which supports consistent styling across pages?
Answer: A shared stylesheet

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 27. Project review and presentation
Learning outcome
Review against requirements, validate links, inspect responsive layout, check keyboard access and document remaining limitations. A static contact form cannot deliver messages without a configured receiver.

Step 1: Instructor explanation and demonstration
Perform a live walkthrough, test at several widths, review source and fix two issues.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Present the site and submit source files or a repository; explain your design decisions.

Quick knowledge check
Question: What should you do with a nonfunctional form backend?
Answer: Disclose the limitation and avoid claiming delivery

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

## 07 · JavaScript fundamentals (2 weeks)

### 28. JavaScript and the console
Learning outcome
JavaScript runs instructions in the browser. Link a script with defer or use a module. console.log helps inspect values. Distinguish syntax errors from unexpected results; read the first error message.

Step 1: Instructor explanation and demonstration
Connect script.js, log a greeting and perform a calculation. Introduce and repair a syntax error.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Make three console outputs using strings and numbers.

Quick knowledge check
Question: Which console method prints a diagnostic value?
Answer: console.log

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 29. Variables, constants and data types
Learning outcome
let declares a reassignable binding; const prevents reassignment of the binding. Common values include strings, numbers, booleans, null and undefined; arrays and objects group values. typeof helps inspect types.

Step 1: Instructor explanation and demonstration
Declare a name, price and inStock flag; compare a number with a numeric string.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Create variables for a fictional order and print their types.

Quick knowledge check
Question: Which declares a binding that cannot be reassigned?
Answer: const

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 30. Operators and expressions
Learning outcome
Arithmetic calculates values, comparison produces booleans, logical operators combine conditions. Prefer === for strict equality. Template literals interpolate expressions. Understand numeric conversion and NaN.

Step 1: Instructor explanation and demonstration
Calculate quantity times price and a discount; compare 5 === '5' with 5 == '5'.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Write a receipt calculation with subtotal, discount and total.

Quick knowledge check
Question: Which operator tests strict equality?
Answer: ===

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 31. Conditions and decisions
Learning outcome
if, else if and else select branches. Use logical operators to express rules and guard invalid input. A switch may suit multiple discrete values. Truthiness is not identical to equality.

Step 1: Instructor explanation and demonstration
Write a grade classification with boundary cases and test invalid values.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Create a delivery fee rule and test three inputs.

Quick knowledge check
Question: What does if evaluate?
Answer: A condition

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 32. Loops and iteration
Learning outcome
for loops use initialization, condition and update; for...of iterates iterable values. while loops repeat while a condition holds. Avoid infinite loops and test boundaries.

Step 1: Instructor explanation and demonstration
Print numbers 1 to 5; iterate a product list; accumulate a total.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Generate a multiplication table and calculate the total of an array.

Quick knowledge check
Question: What prevents a typical counted loop from running forever?
Answer: A terminating condition and update

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 33. Functions, parameters and return values
Learning outcome
A function groups reusable behavior. Parameters receive inputs; return gives a result. Local variables have scope. Distinguish calling a function from referring to it.

Step 1: Instructor explanation and demonstration
Write calculateTotal(price,quantity), return the result and call it with different values.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Write three small functions for total, discount and greeting; test them with examples.

Quick knowledge check
Question: What sends a value back to the caller?
Answer: return

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript

## 08 · Intermediate JavaScript (2 weeks)

### 34. Arrays and common methods
Learning outcome
Arrays are ordered collections with zero-based indexes. push/pop mutate arrays; map transforms, filter selects and find returns a matching element. Some methods return new arrays.

Step 1: Instructor explanation and demonstration
Build a product array, map names, filter in-stock items and find one ID.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Create a list of prices and derive those above a threshold without modifying the original.

Quick knowledge check
Question: Which method returns elements matching a condition?
Answer: filter

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 35. Objects and nested data
Learning outcome
Objects contain named properties; access them with dot or bracket notation. Arrays of objects model real UI data. Destructuring extracts values; optional chaining handles missing properties.

Step 1: Instructor explanation and demonstration
Create an order with customer, items and status; read and update properties.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Model three products and display names and prices in the console.

Quick knowledge check
Question: Which is useful for safely reading an optional nested property?
Answer: Optional chaining

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 36. Scope, callbacks and higher-order functions
Learning outcome
Block scope limits let/const; closures remember lexical bindings. A callback is a function passed to another function. Arrow functions offer shorter syntax but have different this behavior.

Step 1: Instructor explanation and demonstration
Pass a callback to map and create a counter closure. Explain why a callback is not called until the receiving code uses it.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Write a function accepting a transformation callback and test two transformations.

Quick knowledge check
Question: What is a callback?
Answer: A function passed for another operation to use

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 37. Modern JavaScript syntax
Learning outcome
Use destructuring, spread, rest parameters, template literals and optional chaining to express common tasks. Spread makes shallow copies, not deep copies. Default parameters apply to undefined inputs.

Step 1: Instructor explanation and demonstration
Copy an object and override one property; destructure an array; use a default parameter.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Build a function that creates a new updated product object without changing the original.

Quick knowledge check
Question: What does object spread normally create?
Answer: A shallow copy of enumerable own properties

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 38. Modules and error handling
Learning outcome
ES modules use export/import and explicit file paths. Use try/catch for recoverable exceptions and throw meaningful errors. Avoid catching errors silently. Serve module projects via a local server.

Step 1: Instructor explanation and demonstration
Move calculation helpers into a separate module, import them and handle invalid numeric inputs.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Create two modules with named exports and clear error messages.

Quick knowledge check
Question: Which keyword exposes a module binding?
Answer: export

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 39. Problem solving and debugging
Learning outcome
Break a problem into inputs, outputs, rules and edge cases. Use pseudocode, small functions, console inspection and breakpoints. Verify with examples instead of trusting an apparent correct result.

Step 1: Instructor explanation and demonstration
Trace a shopping cart calculation with breakpoints and test zero, negative and decimal inputs.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Solve a simple cart total challenge and provide five test cases.

Quick knowledge check
Question: What is an edge case?
Answer: An input near a boundary or unusual condition

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript

## 09 · DOM manipulation and browser events (1 week)

### 40. DOM selection and content updates
Learning outcome
The DOM is the browser's object representation of HTML. querySelector selects an element; textContent safely sets plain text. createElement builds nodes. Avoid inserting untrusted HTML through innerHTML.

Step 1: Instructor explanation and demonstration
Select a heading, change textContent and append a list item using createElement.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Build a dynamic list from an array and inspect the resulting DOM.

Quick knowledge check
Question: Which property safely displays a user-provided plain string?
Answer: textContent

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 41. Events, forms and validation
Learning outcome
addEventListener registers an event handler. click, input and submit respond to interaction. preventDefault can stop a form's default navigation. Validate for usability; server validation is still required for real submissions.

Step 1: Instructor explanation and demonstration
Build a counter and a form with a submit handler that displays a local confirmation.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Make a to-do form with empty-input validation and keyboard submission.

Quick knowledge check
Question: Which event is useful for handling an entire form submission?
Answer: submit

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 42. Interactive website project
Learning outcome
Separate state, rendering and events. Keep a single source of truth for a list. Add, remove and filter items; use event delegation when suitable. Manage empty states and keyboard usability.

Step 1: Instructor explanation and demonstration
Build a to-do list using an array and a render function; add delete and completed states.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Create a working task manager and explain its state and events.

Quick knowledge check
Question: What should rendering derive from?
Answer: Application state

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

## 10 · APIs, asynchronous JavaScript and browser storage (1 week)

### 43. HTTP, JSON and asynchronous operations
Learning outcome
HTTP methods express requests; status codes indicate outcomes. JSON represents structured data. Promises represent eventual results; async/await makes promise-based code easier to read. A fetch can resolve even when HTTP returns an error.

Step 1: Instructor explanation and demonstration
Fetch a public practice endpoint or a local JSON file; check response.ok and parse JSON. Explain loading and error states.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Load sample data and handle success, empty and failed responses.

Quick knowledge check
Question: What should you check before treating fetch as successful?
Answer: response.ok

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 44. API integration and safe data handling
Learning outcome
Build UI from API data, handle slow networks and invalid responses, and understand CORS as browser policy. Never embed privileged API keys in front-end code. Use authorized public endpoints or mock data.

Step 1: Instructor explanation and demonstration
Create a search interface using a public no-secret endpoint or mock JSON. Add a loading message and error retry.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Build a searchable results list with loading, empty and error states.

Quick knowledge check
Question: Where should privileged API credentials live?
Answer: A protected server-side environment

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 45. Local storage and data project
Learning outcome
localStorage stores strings by origin; JSON.stringify/parse serializes objects. sessionStorage lasts for a tab session. Storage is not an appropriate place for secrets or sensitive records. Handle missing or malformed saved data.

Step 1: Instructor explanation and demonstration
Persist the task list, reload, recover from invalid JSON and add a clear-data action.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Extend the task manager with persistence and an explicit reset.

Quick knowledge check
Question: Why avoid storing sensitive tokens in localStorage?
Answer: Scripts on the origin can access it

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript

## 11 · Git, GitHub and deployment (1 week)

### 46. Version control and Git workflow
Learning outcome
Git tracks snapshots of files. A repository has a working tree, staging area and commit history. git status, add, commit, log and diff help manage changes. Use .gitignore for generated files and secrets.

Step 1: Instructor explanation and demonstration
Initialize a practice repository, stage and commit a small site, then inspect the diff after editing.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Create three meaningful commits and explain what each records.

Quick knowledge check
Question: What does git commit record?
Answer: A snapshot of staged changes

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://docs.github.com/en/get-started

### 47. GitHub, branches and collaboration
Learning outcome
GitHub hosts Git repositories. Remote branches, push, pull and pull requests support collaboration. A branch isolates changes. Resolve conflicts by understanding both changes; never commit credentials.

Step 1: Instructor explanation and demonstration
Create a practice branch, change a heading, merge or open a pull request, and inspect history.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Push an authorized repository with README, .gitignore and feature branch.

Quick knowledge check
Question: Why create a feature branch?
Answer: To isolate work for review

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://docs.github.com/en/get-started

### 48. Publish a static website
Learning outcome
A deployment serves a built or static site to users. Use a suitable static hosting service such as GitHub Pages; configure paths correctly. HTTPS protects transport. Inspect deployed links and mobile behavior; DNS and custom domains are optional.

Step 1: Instructor explanation and demonstration
Publish the HTML/CSS project through an available static host and test the public URL.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Submit a deployed URL, repository and README explaining local setup.

Quick knowledge check
Question: What verifies a successful deployment?
Answer: Opening and testing the deployed site

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://docs.github.com/en/get-started

## 12 · Modern JavaScript development tools (1 week)

### 49. Node.js, npm and package management
Learning outcome
Node.js executes JavaScript outside the browser. npm installs dependencies and runs scripts; package.json describes a project, and a lockfile records dependency resolution. Use a supported Node version and review package trust.

Step 1: Instructor explanation and demonstration
Install or open Node, verify node and npm versions, initialize a practice project and run an npm script.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Explain dependencies versus devDependencies and create a working package script.

Quick knowledge check
Question: Which file normally declares npm scripts?
Answer: package.json

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://vite.dev/guide/

### 50. Vite, development server and builds
Learning outcome
Vite provides a development server and production build. Development convenience differs from optimized output. Environment variables exposed to browser code are public. Use the official setup instructions for the installed version.

Step 1: Instructor explanation and demonstration
Create a vanilla Vite project, run npm install, npm run dev and npm run build; inspect the output directory.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Move a small JS project into Vite and demonstrate its production build.

Quick knowledge check
Question: Which output is deployed to static hosting?
Answer: The production build output

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://vite.dev/guide/

### 51. Code quality and project organization
Learning outcome
Separate components, utilities, assets and styles. Format consistently, lint when useful and keep dependencies minimal. A README explains installation and scripts. Review AI-generated code before using it.

Step 1: Instructor explanation and demonstration
Refactor a messy small app into modules, run lint if configured, and document commands.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Submit a clean Vite project with a reproducible build and README.

Quick knowledge check
Question: Why keep a lockfile?
Answer: To support reproducible dependency installation

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://vite.dev/guide/

## 13 · TypeScript fundamentals (1 week)

### 52. Types, inference and function signatures
Learning outcome
TypeScript checks types during development and compiles to JavaScript. Use string, number, boolean and inferred types. Annotate function parameters and return values when useful. Types do not validate real external data at runtime.

Step 1: Instructor explanation and demonstration
Create a typed function, provoke a type error and correct it. Compare inferred and annotated types.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Write typed price and formatting functions.

Quick knowledge check
Question: What happens to TypeScript types at runtime?
Answer: They are generally erased during compilation

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://www.typescriptlang.org/docs/handbook/intro.html

### 53. Interfaces, unions and narrowing
Learning outcome
Interfaces and type aliases describe shapes. Union types represent alternatives; narrowing checks which alternative applies. Optional properties may be absent. Avoid any when a safe type is available.

Step 1: Instructor explanation and demonstration
Model Product and a loading/success/error union. Narrow a value with a discriminator.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Type an array of products and an API-result union.

Quick knowledge check
Question: What does a union type represent?
Answer: One of several possible types

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://www.typescriptlang.org/docs/handbook/intro.html

### 54. Typed modules and practical migration
Learning outcome
Use TypeScript modules and compiler settings. Convert incrementally, keep strict checks, and validate external JSON before assuming its shape. Generic functions describe reusable relationships.

Step 1: Instructor explanation and demonstration
Convert one Vite utility to TypeScript and handle unknown JSON with a runtime check.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Migrate a small task list or calculator to typed modules and build it.

Quick knowledge check
Question: Why validate external JSON even with TypeScript?
Answer: Runtime data can differ from declared types

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://www.typescriptlang.org/docs/handbook/intro.html

## 14 · React fundamentals (2 weeks)

### 55. Components and JSX
Learning outcome
React builds interfaces from reusable components. JSX describes UI with JavaScript expressions and HTML-like syntax. Component names begin with uppercase letters. Keep rendering predictable and use semantic elements.

Step 1: Instructor explanation and demonstration
Create a React project with Vite and make Header and ServiceCard components.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Build a page from at least three components.

Quick knowledge check
Question: What is a React component?
Answer: A reusable unit of UI

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://react.dev/learn

### 56. Props and composition
Learning outcome
Props pass data from a parent to a child; treat them as read-only. Children enable composition. Keep components focused and reuse them rather than duplicating markup.

Step 1: Instructor explanation and demonstration
Pass title, price and description to a card and render multiple cards.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Create reusable Button and ProductCard components with props.

Quick knowledge check
Question: How does a parent usually pass data to a child?
Answer: Props

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://react.dev/learn

### 57. State and events
Learning outcome
useState stores component state; updating state schedules rendering. Use event handlers to respond to users. Do not mutate arrays or objects in state directly; use functional updates when derived from previous state.

Step 1: Instructor explanation and demonstration
Build a counter and toggle; add an item immutably to state.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Create an interactive quantity selector with valid limits.

Quick knowledge check
Question: Which hook stores local component state?
Answer: useState

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://react.dev/learn

### 58. Lists, keys and conditional rendering
Learning outcome
Map arrays to components and assign stable keys from data identifiers. Conditional rendering displays suitable UI for loading, empty or other states. Avoid array indexes as keys for changing lists.

Step 1: Instructor explanation and demonstration
Render a filtered product list with stable IDs and an empty message.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Build filterable cards and explain how keys help reconciliation.

Quick knowledge check
Question: What makes a useful list key?
Answer: A stable unique item identifier

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://react.dev/learn

### 59. React forms and validation
Learning outcome
Controlled inputs derive their value from state and update through onChange. Submit handlers validate and process values. Use labels and accessible errors. Avoid storing derived values unnecessarily.

Step 1: Instructor explanation and demonstration
Build a controlled contact form with inline validation and no real message sending.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Create a React form with name, email and clear error messages.

Quick knowledge check
Question: What controls a controlled input's displayed value?
Answer: React state

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://react.dev/learn

### 60. Effects and lifecycle thinking
Learning outcome
useEffect synchronizes with external systems after rendering. Dependencies determine when it reruns; cleanup removes subscriptions or cancels stale work. Avoid using effects for simple derived calculations.

Step 1: Instructor explanation and demonstration
Create an effect for document title and a request with cleanup; compare with derived filtered data.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Build a small component that loads mock data and handles errors without stale updates.

Quick knowledge check
Question: What is a good use of an effect?
Answer: Synchronizing with an external system

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://react.dev/learn

## 15 · React application development (1 week)

### 61. Routing and application structure
Learning outcome
Client-side routing maps URLs to views and supports navigation without full reloads. Use an appropriate routing library and documented APIs. Handle not-found pages and refresh/deep links on the deployed host.

Step 1: Instructor explanation and demonstration
Build home, products and detail routes with navigation and a not-found view.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Create a multi-view React application and test direct navigation.

Quick knowledge check
Question: Why handle unknown routes?
Answer: To show a useful not-found page

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://react.dev/learn

### 62. Shared state and API-driven UI
Learning outcome
Lift state to the nearest common parent when components share it. Context can distribute appropriate shared values; avoid excessive global state. Load data with clear status and validate API responses.

Step 1: Instructor explanation and demonstration
Build a shared cart or favorites state; fetch mock products and show loading/error states.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Connect a list and summary through shared state and implement a retry action.

Quick knowledge check
Question: When is lifting state useful?
Answer: When sibling components need the same data

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://react.dev/learn

### 63. React application project
Learning outcome
Combine routing, reusable components, forms, state and API data into one coherent application. Test mobile layouts, empty states and errors. Avoid storing payment or credential secrets in the browser.

Step 1: Instructor explanation and demonstration
Review a fictional product catalog or service dashboard, implement a small feature and create a production build.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Deploy a functional React project with accessible navigation, search/filter, state and README.

Quick knowledge check
Question: What should be tested beyond the successful data response?
Answer: Loading, empty and error states

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://react.dev/learn

## 16 · Accessibility, SEO, testing and performance (1 week)

### 64. Accessibility and SEO fundamentals
Learning outcome
Use semantic HTML, labels, descriptive links, alternative text, focus order and sufficient contrast. SEO uses meaningful titles, useful content, crawlable links and metadata; indexing is not guaranteed. Accessible design benefits many users.

Step 1: Instructor explanation and demonstration
Audit a project using keyboard navigation and an accessibility checker; inspect title and headings.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Fix three accessibility issues and add meaningful title/description metadata.

Quick knowledge check
Question: What should a decorative image usually use?
Answer: Empty alt text

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 65. Testing, debugging and front-end security
Learning outcome
Test pure functions, components and user flows. Include normal, edge and error cases; manually verify on browsers and devices. Treat external input as untrusted; avoid unsafe HTML, leaked secrets and unauthorized data.

Step 1: Instructor explanation and demonstration
Write simple assertions or use a test runner; inspect Console and Network. Demonstrate safe text rendering.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Add tests for calculations, form validation and one main UI interaction.

Quick knowledge check
Question: What is a good security default for displaying untrusted text?
Answer: Render as text rather than raw HTML

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 66. Performance and final release checks
Learning outcome
Measure before optimizing. Reduce large assets, reserve image dimensions, lazy-load noncritical images and avoid needless dependencies. Inspect network and performance tools; build and test actual output.

Step 1: Instructor explanation and demonstration
Run a browser audit, inspect large requests, compress an image and compare before/after.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Create a release checklist covering performance, accessibility, links, errors and deployment.

Quick knowledge check
Question: What should guide optimization?
Answer: Measured bottlenecks

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

## 17 · Professional portfolio and final capstone project (2 weeks)

### 67. Portfolio strategy and professional presentation
Learning outcome
A portfolio demonstrates actual work and reasoning. Include clear project summaries, live links, repositories, responsibilities and limitations. Do not claim features you did not build.

Step 1: Instructor explanation and demonstration
Review a fictional portfolio and draft case studies for the static and React projects.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Write two honest project case studies and sketch a portfolio page.

Quick knowledge check
Question: What makes a portfolio credible?
Answer: Verifiable projects and clear responsibilities

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 68. Capstone brief and architecture
Learning outcome
Choose a realistic front-end project such as a service booking UI, product catalog or learning dashboard. Define user stories, data model, routes, components and acceptance criteria. Use mock services for unavailable backends.

Step 1: Instructor explanation and demonstration
Create a capstone plan and break it into a small prioritized backlog.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Submit wireframes, requirements, data model and implementation milestones.

Quick knowledge check
Question: What defines completion of a user story?
Answer: Testable acceptance criteria

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 69. Capstone implementation: structure and design
Learning outcome
Build the layout and component structure first. Use semantic markup, responsive CSS and consistent visual tokens. Establish routing and sample data before complex interactions.

Step 1: Instructor explanation and demonstration
Implement the main screens, navigation and responsive component system.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Complete the visual structure and test narrow, medium and wide screens.

Quick knowledge check
Question: Why build reusable components?
Answer: Consistency and maintainability

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 70. Capstone implementation: behavior and data
Learning outcome
Add validated forms, filtering, state management and API or mock data integration. Provide loading, empty and error feedback. Do not simulate successful real payments or sensitive submissions as if they were live.

Step 1: Instructor explanation and demonstration
Implement the highest-priority user flow and demonstrate failure handling.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Complete core interactions and document which integrations are mocked.

Quick knowledge check
Question: How should unavailable backend behavior be represented?
Answer: Clearly labeled mock or limitation

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 71. Capstone quality review and deployment
Learning outcome
Test functionality, accessibility, mobile design, performance and code quality. Record defects and fix high-priority ones. Build and deploy from a clean repository; verify the deployed URL and instructions.

Step 1: Instructor explanation and demonstration
Perform a structured review, run production build and test the hosted site.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Submit a live demo, source repository, test results and known limitations.

Quick knowledge check
Question: What should be verified after deployment?
Answer: Real hosted user flows and links

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 72. Final demonstration and next steps
Learning outcome
Explain the problem, architecture, key implementation choices, tests and tradeoffs. Demonstrate the application live and answer questions. Identify improvements and a learning plan; certification follows Academy policy.

Step 1: Instructor explanation and demonstration
Present the capstone, review rubric and ask the learner to explain a component, CSS layout and JS event.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Try it yourself
Submit portfolio, capstone source/live URL and reflection; complete final instructor review.

Quick knowledge check
Question: What demonstrates understanding most directly?
Answer: Explaining and modifying your own working code

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/

## Projects
Submit the responsive multi-page website and JavaScript task manager. Include source files, screenshots of mobile and desktop layouts, accessible labels, working interactions, persistence, error states and a short explanation. Rubric: HTML/CSS 30, responsive design and usability 25, JavaScript 30, verification and explanation 15.

Submit a deployed responsive React application, GitHub repository, README, portfolio case study, test evidence and known limitations. Demonstrate routing, components, state, forms and API/mock data. Rubric: functionality 30, design and accessibility 25, maintainable code 20, testing and deployment 15, demonstration 10.