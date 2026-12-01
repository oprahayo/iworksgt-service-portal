# iWorks Global Academy — Complete Front-End Web Development tutorials

24 weeks · 72 two-hour instructor-led lessons · 144 guided hours · 72 suggested practice hours. Flexible pacing; practice and explain each skill before marking a lesson complete. Part 1 (modules 01–10) and Part 2 (modules 11–17). Original examples and exercises, aligned to MDN Curriculum Core and selected Extensions, W3C WAI tutorials and web.dev. This alignment is not external accreditation.

## 01 · Introduction to web development (1 week)

### 01. How websites and the internet work
Learning outcome
A website is a collection of pages; a web application also lets people perform tasks. A browser requests resources from a server using HTTP or HTTPS. A domain is a human-readable address, DNS maps it to infrastructure, and hosting serves the files. Front-end means the interface running in the browser; back-end means server-side processing and data. HTML is structure, CSS appearance, JavaScript behavior.

Step 1: Instructor explanation and demonstration
Open a familiar website. Identify the address bar, navigation, content and a form. Open developer tools and observe one Network request; compare the response with the page.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
The address has a scheme (https), a host (example.com) and a path (/). DNS resolves the host; the browser establishes a connection and requests the resource. The response has headers and usually a body. The browser then parses HTML, loads CSS and JavaScript, and renders the page. A 404 means the requested resource was not found; a 500-class response generally indicates a server-side problem. HTTPS protects data in transit but does not guarantee that a site is trustworthy.

Example (copy into the indicated file or tool)
```
Browser: https://example.com/
DevTools → Network → reload → select document
Request method: GET
Status: 200 (successful response)
Content-Type: text/html
```

Illustrated example: How websites and the internet work — Example / starting point: Browser: https://example.com/; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Open Network before reloading. Select the document rather than a font or image. Do not confuse a search-engine result with the website itself. If offline, draw the request and response on paper.

Question: Explain why a static website can be hosted without a database.
Answer: Its files can be served directly; a database is only needed when the application requires it.

Try it yourself
Sketch browser → DNS/server → response → page. Identify three front-end features and two possible server-side tasks on a shop website.

Quick knowledge check
Question: Which technology describes the page structure?
Answer: HTML

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/Getting_started/Web_standards/How_the_web_works
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 02. Computer basics, files and developer setup
Learning outcome
A folder groups related files. Extensions such as .html, .css and .js describe file types. A text editor changes source code, while a browser interprets it. Save files as plain text with correct extensions; use lowercase names without spaces. VS Code is a useful editor; no paid software is needed. The terminal runs commands in the current directory.

Step 1: Instructor explanation and demonstration
Install or open VS Code and a browser. Create frontend-training, open the folder, create index.html, style.css and script.js. Explain cd and directory listing (ls or dir). Open index.html in the browser.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
A project folder is the root from which relative paths are resolved. Use the editor's Open Folder command rather than opening unrelated files. A terminal is optional for the first HTML lesson but later runs Git and npm. File extensions may be hidden by the operating system; ensure index.html is not index.html.txt. Save changes with Ctrl+S or Cmd+S. Learn to search official docs, describe errors and ask a clear question with the relevant code; these are professional skills, not signs of failure.

Example (copy into the indicated file or tool)
```
frontend-training/
  index.html
  css/style.css
  js/script.js
  images/
Terminal: pwd (macOS/Linux) or Get-Location (PowerShell)
Terminal: ls (macOS/Linux) or dir (Windows)
```

Illustrated example: Computer basics, files and developer setup — Example / starting point: frontend-training/; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Create the folder through File Explorer/Finder, then reopen it in VS Code. Type a short text in index.html, save, and double-click the file. Check the browser address starts with file: for a local file; later use a local server for modules and fetch.

Question: What is the difference between a browser and an editor?
Answer: The editor changes source files; the browser interprets and displays them.

Try it yourself
Create the three files independently, save them, locate the folder and reopen it in the editor. Show the difference between the source and browser output.

Quick knowledge check
Question: Which tool displays the rendered web page?
Answer: Browser

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/Getting_started/Environment_setup/Installing_software
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 03. Your first web page
Learning outcome
HTML uses elements such as headings and paragraphs. Tags describe meaning; the document includes a doctype, html, head and body. The browser displays the body, while the title appears in the tab. Save and refresh after editing. A local file is not yet a publicly hosted website.

Step 1: Instructor explanation and demonstration
Type <!doctype html>, <html lang="en">, <head><meta charset="utf-8"><title>My first page</title></head>, and <body><h1>Hello, world!</h1><p>I am learning web development.</p></body>, then close html. Open it and change the heading.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
The doctype tells the browser to use modern HTML rules. html wraps the document; lang helps assistive technology pronounce content. head contains metadata, not visible page content. charset controls character decoding and viewport supports responsive sizing. title names the browser tab. h1 is the main heading and p represents a paragraph. A closing tag starts with a slash. Save the document, open it in a browser and inspect the Elements panel to see the parsed tree.

Example (copy into the indicated file or tool)
```
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>My first page</title>
</head>
<body>
  <h1>Hello, world!</h1>
  <p>I am learning web development.</p>
</body>
</html>
```

Illustrated example: Your first web page — Example / starting point: <!doctype html>; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Change Hello, world! to your name and refresh. Then change title and observe that the browser tab, not the heading, changes. If you see the source as plain text, verify the extension and browser. Do not use a word processor to save HTML.

Question: Where would you place a second paragraph?
Answer: Inside body, after the first paragraph, using another p element.

Try it yourself
Build an introduction page with your own heading, two paragraphs and a page title. Explain what happens when you save and refresh. Do not copy the trainer's personal details.

Quick knowledge check
Question: Where does the visible page content belong?
Answer: body

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/Getting_started/Your_first_website/Creating_the_content
https://developer.mozilla.org/en-US/docs/Learn_web_development/

## 02 · HTML fundamentals (2 weeks)

### 04. HTML document structure and attributes
Learning outcome
Elements have opening and closing tags except void elements. Attributes add information, such as lang or id. Correct nesting creates a tree. Use a doctype and a viewport meta tag for mobile rendering; declare UTF-8.

Step 1: Instructor explanation and demonstration
Create a complete HTML document and deliberately misnest tags. Inspect the repaired DOM, then correct the source.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
A tag marks the beginning or end of an element; an element includes its content and attributes. id should be unique within a page; class can be reused. A void element such as hr or img has no closing tag. Attribute values should be quoted. The DOM is a tree of parents, children and siblings: main contains h1, p and hr. The browser may recover from malformed HTML, but valid source is easier to debug. Use comments for developer notes, not hidden secrets: <!-- note --> is still public source.

Example (copy into the indicated file or tool)
```
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>Practice</title></head>
<body><main id="content"><h1>Welcome</h1><p class="intro">Learn HTML.</p><hr></main></body></html>
```

Illustrated example: HTML document structure and attributes — Example / starting point: <!doctype html>; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Compare View Source with the Elements tree. Deliberately write <p><strong>text</p></strong>, then repair it to <p><strong>text</strong></p>. Validate a saved file with the Nu HTML Checker.

Question: Can two elements share the same class?
Answer: Yes; IDs should be unique, classes are reusable.

Try it yourself
Build a valid document with lang, charset, viewport, title and one main heading.

Quick knowledge check
Question: Which attribute declares the document language?
Answer: lang

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/Core/Structuring_content/Basic_HTML_syntax
https://developer.mozilla.org/en-US/docs/Web/HTML

### 05. Text, headings and semantic meaning
Learning outcome
Heading levels describe hierarchy, not text size. Use paragraphs for prose, strong for importance, em for emphasis and lists for grouped items. Semantic HTML communicates structure to browsers and assistive tools.

Step 1: Instructor explanation and demonstration
Create a short article with h1, h2, p, strong and em. Compare semantic tags with arbitrary div elements.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Semantic HTML describes purpose instead of appearance. h1 through h6 are heading levels, not font-size commands; keep a logical outline. strong indicates importance and em stress emphasis. b and i have other semantic uses, but use CSS if the only aim is visual styling. blockquote is for an extended quotation; the cite attribute can identify its source. Use br for meaningful line breaks such as poetry, not to create page spacing. Later use CSS for sizes and margins.

Example (copy into the indicated file or tool)
```
<article>
  <h1>Learning web development</h1>
  <p>Start with <strong>HTML</strong> before styling.</p>
  <h2>First steps</h2>
  <p><em>Practice every day.</em></p>
  <blockquote cite="https://example.com/">A sample quotation.</blockquote>
</article>
```

Illustrated example: Text, headings and semantic meaning — Example / starting point: <article>; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Turn off CSS in DevTools or inspect the outline using an accessibility tool. A page should still communicate its structure. Do not use h4 just because its default font is smaller.

Question: Why not use five br elements between sections?
Answer: Spacing belongs in CSS; breaks should represent meaningful content breaks.

Try it yourself
Write a two-section article with one h1 and meaningful subheadings.

Quick knowledge check
Question: Why use h2 for a subsection?
Answer: To express document hierarchy

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/Core/Structuring_content/Headings_and_paragraphs
https://developer.mozilla.org/en-US/docs/Web/HTML

### 06. Links, images and file paths
Learning outcome
Anchors use href; images use src and meaningful alt text. Relative paths resolve from the current file, absolute URLs include a scheme and host. Decorative images can have empty alt text. Avoid hotlinking media without permission.

Step 1: Instructor explanation and demonstration
Create about.html and link it from index.html. Add a locally saved permitted image in images/. Test a broken path and repair it.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
href sets the destination of a link; src specifies a resource to load. Relative paths start from the containing document; ../ goes up one folder. A fragment such as #contact points to an element with that ID. A link navigates; a button performs an action. Alt text communicates the image's purpose; use alt="" for genuinely decorative imagery. Provide image dimensions matching the original ratio to reserve space. Explain audio/video controls, captions and transcripts: <video controls src="demo.mp4"><track kind="captions" src="demo.vtt" srclang="en" label="English"></video> (use actual files).

Example (copy into the indicated file or tool)
```
<a href="about.html">About us</a>
<a href="https://example.com/">Example website</a>
<a href="#contact">Jump to contact</a>
<img src="images/team.jpg" alt="Our design team at work" width="640" height="400">
<section id="contact"><h2>Contact</h2></section>
<figure><img src="images/logo.svg" alt="iWorks"><figcaption>Example brand mark</figcaption></figure>
```

Illustrated example: Links, images and file paths — Example / starting point: <a href="about.html">About us</a>; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Put a permitted image in images/. Test all links, including the fragment. Rename the image temporarily to observe alt text. Avoid using 'click here' or an image filename as meaningful alt text. Do not invent a caption track; create a real VTT file if demonstrating video.

Question: How do you link from pages/about.html back to index.html in the root?
Answer: Use href="../index.html".

Try it yourself
Build two linked pages and an image with suitable alt text.

Quick knowledge check
Question: What attribute identifies an anchor destination?
Answer: href

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://www.w3.org/WAI/tutorials/images/
https://developer.mozilla.org/en-US/docs/Web/HTML

### 07. Lists, tables and structured content
Learning outcome
Use ul for unordered lists, ol for ordered steps, and dl for terms. Use tables for genuinely tabular data, with caption, th and scope where appropriate. Tables are not a page-layout technique.

Step 1: Instructor explanation and demonstration
Create a recipe list and a course timetable table with headers. Inspect keyboard navigation and structure.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
ul represents an unordered group, ol a sequence and dl a list of terms and descriptions. li belongs inside ul or ol. A table organizes data into rows (tr) and cells (td); th identifies headers. scope="col" or "row" clarifies which cells a header describes. caption names the table, and thead/tbody group its sections. Use CSS for layouts; a table used only for positioning makes navigation confusing. On narrow screens, allow a genuinely wide data table to scroll within its own container.

Example (copy into the indicated file or tool)
```
<ul><li>Web design</li><li>Hosting</li></ul>
<ol><li>Request a quote</li><li>Approve the design</li></ol>
<dl><dt>HTML</dt><dd>Page structure</dd></dl>
<table><caption>Training fees</caption><thead><tr><th scope="col">Course</th><th scope="col">Fee</th></tr></thead><tbody><tr><th scope="row">HTML</th><td>100</td></tr></tbody></table>
```

Illustrated example: Lists, tables and structured content — Example / starting point: <ul><li>Web design</li><li>Hosting</li></ul>; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Add another course row and a third column. Ensure headings align with data. Make a list of lesson steps and choose ol rather than manually writing 1, 2, 3. Check keyboard navigation and readable text.

Question: Which tag identifies a table header cell?
Answer: th; use scope to clarify the row or column it describes.

Try it yourself
Make a services price table and a list of booking steps.

Quick knowledge check
Question: When is a table appropriate?
Answer: For rows and columns of related data

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://www.w3.org/WAI/tutorials/tables/
https://developer.mozilla.org/en-US/docs/Web/HTML

### 08. Forms and input controls
Learning outcome
A form collects input; label associates a description with a control. Use appropriate types, required, name, select and textarea. GET can put values in the URL; POST sends data in the request body. HTML validation is not server-side security.

Step 1: Instructor explanation and demonstration
Build a name/email/message form with label for matching id. Test required and email validation. Prevent real submission during practice.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
A form groups interactive controls. label for matches the input id; name is the key used in submitted data. type="email" gives useful browser validation, required prevents an empty valid submission, autocomplete helps users. textarea supports multiline content. The button element is an interactive control for an action and can contain text or an icon. type="submit" sends a form through its submit event; type="reset" restores initial values (use cautiously); type="button" has no default submission and can trigger a custom action with JavaScript. Always specify type inside a form because a button defaults to submit there. A disabled button cannot be activated; explain why an action is disabled. A link with href is for navigation, not a substitute for a button. Use fieldset and legend for radio/checkbox groups, select/option for choices. For an icon-only button provide an accessible name such as aria-label="Close". POST is not encryption: use HTTPS and server-side validation in production. This example deliberately prevents actual submission.

Example (copy into the indicated file or tool)
```
<form id="contact-form">
  <label for="email">Email address</label>
  <input id="email" name="email" type="email" required autocomplete="email">
  <label for="message">Message</label>
  <textarea id="message" name="message" required></textarea>
  <button type="submit">Send message</button>
  <button type="reset">Clear form</button>
  <button type="button" id="preview">Preview</button>
</form>
<script>
  document.querySelector('#contact-form').addEventListener('submit', event => { event.preventDefault(); alert('Practice form only'); });
</script>
```

Illustrated example: Forms and input controls — Example / starting point: <form id="contact-form">; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Leave email blank and press Send; enter an invalid email; enter a valid one; compare Clear and Preview. Tab through the controls and press Enter or Space on the appropriate button. Inspect the event handler. Common mistakes: placeholder as label, missing name, unspecified button type, pretending a demo form sends mail. Add a checkbox with label and a select with options before the submit button.

Question: What happens if a plain button inside a form has no type?
Answer: It normally acts as a submit button; use type="button" for non-submission actions.

Try it yourself
Create a contact form with accessible labels and appropriate input types; explain why a server is needed to receive messages.

Quick knowledge check
Question: What connects a label to a specific input?
Answer: Matching for and id

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/button
https://developer.mozilla.org/en-US/docs/Web/HTML

### 09. Semantic multi-page website
Learning outcome
Header, nav, main, article, section and footer help communicate page structure. Use consistent navigation and unique page titles. Validate the markup and test links; semantic elements do not automatically style a page.

Step 1: Instructor explanation and demonstration
Build home, about and contact pages with consistent semantic structure. Open all internal links.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
header introduces a page or section, nav identifies major navigation, main contains the unique main content, section groups a themed part with an appropriate heading, article stands alone, aside is related but tangential, and footer provides closing information. A div is a neutral block container; span is inline and neither gives meaning by itself. Use semantic elements when appropriate rather than piling on ARIA roles. Mark the current page with aria-current="page" on its navigation link. Give every page its own descriptive title and h1; use a skip link when repeated navigation is substantial.

Example (copy into the indicated file or tool)
```
<header><a href="index.html">Studio</a><nav aria-label="Main"><a href="about.html">About</a><a href="contact.html">Contact</a></nav></header>
<main><h1>Web design services</h1><section><h2>Our services</h2><article><h3>Website design</h3><p>Responsive sites.</p></article></section></main>
<footer><p>Example Studio</p></footer>
```

Illustrated example: Semantic multi-page website — Example / starting point: <header><a href="index.html">Studio</a><nav aria-label="Main"><a href="about.html"…; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Copy the page into about.html and contact.html, change title and h1, and verify navigation in each direction. Inspect landmarks in accessibility tools. Avoid multiple visible main landmarks. Use the Nu checker at https://validator.w3.org/nu/.

Question: Why use nav instead of only a div?
Answer: It identifies a navigation landmark and communicates the purpose of the links.

Try it yourself
Create a three-page unstyled business site with an accessible contact form and navigation.

Quick knowledge check
Question: Which element represents primary page content?
Answer: main

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://www.w3.org/WAI/tutorials/page-structure/
https://developer.mozilla.org/en-US/docs/Web/HTML

## 03 · CSS fundamentals (2 weeks)

### 10. CSS syntax and selectors
Learning outcome
CSS rules select elements and apply property:value declarations. Classes are reusable; IDs identify unique elements. External CSS links keep presentation separate from HTML. Inspect the applied rules in developer tools.

Step 1: Instructor explanation and demonstration
Link style.css with rel="stylesheet". Style h1, .card and a button. Disable a rule in Inspect Element.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
A selector matches elements; the declaration block contains property/value pairs separated by semicolons. body is a type selector, .card a class, #featured an ID, .card h2 a descendant selector and :hover a pseudo-class. An external stylesheet is loaded through link; inline style affects one element and is harder to reuse. CSS comments use /* ... */. Explain property inheritance and the DevTools Styles panel before adding complex rules.

Example (copy into the indicated file or tool)
```
<!-- In head: -->
<link rel="stylesheet" href="style.css">
/* style.css */
body { font-family: system-ui, sans-serif; color: #242424; }
.card { padding: 1rem; border: 1px solid #ddd; }
.card h2 { color: #b94a0a; }
#featured { background: #fff3e8; }
button:hover { background: #eee; }
```

Illustrated example: CSS syntax and selectors — Example / starting point: <!-- In head: -->; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Create two cards and assign id="featured" to just one. Inspect which rules match each element. Remove the stylesheet link to see unstyled markup; restore it. A common error is writing class=".card" in HTML; the dot belongs only in CSS.

Question: Which part of .card { padding: 1rem; } is the property?
Answer: padding; 1rem is its value.

Try it yourself
Apply three selectors and explain which elements each matches.

Quick knowledge check
Question: What selects elements with class card?
Answer: .card

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/Core/Styling_basics
https://developer.mozilla.org/en-US/docs/Web/CSS

### 11. Cascade, specificity and inheritance
Learning outcome
When rules compete, origin, importance, cascade layers, specificity and source order affect the result. Some properties such as color inherit; margins generally do not. Prefer simple selectors and avoid unnecessary !important.

Step 1: Instructor explanation and demonstration
Give a paragraph competing element and class colors. Inspect the winning rule; then demonstrate inherited font-family.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
The cascade decides which declaration wins. Within the same origin and importance, layers are considered before specificity; then source order resolves ties. A type selector contributes to the type column, a class to the class column and an ID to the ID column. main .note has one class plus one type and beats .note in the same layer. Font family inherits into the paragraph; margins do not generally inherit. Use inherited values and simple component classes, and avoid using !important as a routine repair.

Example (copy into the indicated file or tool)
```
p { color: #333; }
.note { color: #a13b00; }
main .note { color: #064e3b; }
main { font-family: system-ui; }
/* HTML: <main><p class="note">Example</p></main> */
```

Illustrated example: Cascade, specificity and inheritance — Example / starting point: p { color: #333; }; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Inspect the computed color; disable main .note and note the change. Add two equal-specificity .note rules; the later wins. If your expected color does not apply, inspect the winning rule, selector match, invalid value and cascade layer before adding more specificity.

Question: What resolves equally specific rules in the same layer and origin?
Answer: Later source order.

Try it yourself
Fix a conflicting style without !important and explain why it wins.

Quick knowledge check
Question: Which typically has higher specificity?
Answer: A class selector

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/CSS/CSS_cascade/Specificity
https://developer.mozilla.org/en-US/docs/Web/CSS

### 12. Colors, typography and units
Learning outcome
Use hex, rgb or hsl colors; choose contrast for readable text. font-family, font-size, font-weight and line-height shape typography. rem relates to root font size; percentages depend on context; px is a CSS unit.

Step 1: Instructor explanation and demonstration
Style headings and paragraphs with a limited palette and rem sizes. Compare a cramped line-height with a comfortable one.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
A color value can use hex, rgb or hsl. Use custom properties (variables) to share brand colors; var() reads the value. rem is relative to the root font size; em typically relates to an element's font size; ch approximates the width of the zero glyph. vw uses viewport width; clamp sets minimum, preferred and maximum values. line-height without units scales with font size. System fonts load quickly; use @font-face or a permitted web font with fallbacks if appropriate. Contrast is about relative luminance, not whether a color looks bright; check actual foreground/background pairs.

Example (copy into the indicated file or tool)
```
html { font-size: 100%; }
:root { --brand: #b94708; --text: #222; }
body { color: var(--text); font-family: system-ui, sans-serif; line-height: 1.6; }
h1 { font-size: clamp(1.8rem, 4vw, 3rem); }
.lead { font-size: 1.125rem; max-width: 65ch; }
a { color: var(--brand); }
```

Illustrated example: Colors, typography and units — Example / starting point: html { font-size: 100%; }; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Zoom to 200% and verify text still fits. Compare light gray text with dark text. Change --brand once and inspect all links. Do not use tiny fixed font sizes or rely on color alone for meaning. Practice a typography scale of 1rem, 1.25rem and 2rem.

Question: What does the middle argument of clamp represent?
Answer: A preferred fluid value constrained by the minimum and maximum.

Try it yourself
Create a small style guide with text hierarchy, three colors and consistent spacing.

Quick knowledge check
Question: What is rem relative to?
Answer: Root element font size

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://web.dev/learn/css/typography
https://developer.mozilla.org/en-US/docs/Web/CSS

### 13. Box model and sizing
Learning outcome
Every element has content, padding, border and margin. border-box includes padding and border in specified width/height. max-width can prevent overly wide content. Margin separates boxes; padding is internal space.

Step 1: Instructor explanation and demonstration
Inspect a card with width, padding, border and margin. Toggle box-sizing and observe dimensions.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
The box model has content, padding, border and margin. Under content-box, width excludes padding and border; the example would occupy 276px before margins. Under border-box, width includes them. Margin is outside the box and may collapse vertically in normal block layout; gap is useful for flex/grid. Use max-width:100% to help a fixed-size card fit its parent. Inspect box dimensions in the computed style panel. Prefer logical properties (padding-inline, margin-block) when supporting different writing directions.

Example (copy into the indicated file or tool)
```
*, *::before, *::after { box-sizing: border-box; }
.card { width: 240px; max-width: 100%; padding: 16px; border: 2px solid #aaa; margin: 12px; }
/* border-box width = 240px; content width = 240 - 32 - 4 = 204px */
```

Illustrated example: Box model and sizing — Example / starting point: *, *::before, *::after { box-sizing: border-box; }; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Toggle box-sizing and predict the outer width. Increase padding to 24px, measure the content. Use margin-inline:auto on a constrained block to center it. A common mistake is combining width:100% with extra padding under content-box and causing overflow.

Question: With border-box width 200px, padding 10px each side and border 2px each side, what is content width?
Answer: 176px.

Try it yourself
Create three cards with equal padding and consistent margins. Explain their box model.

Quick knowledge check
Question: Which property controls inner spacing?
Answer: padding

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/CSS/CSS_box_model
https://developer.mozilla.org/en-US/docs/Web/CSS

### 14. Display, positioning and overflow
Learning outcome
Block elements start on a new line; inline elements flow with text. Relative positioning offsets from normal position; absolute uses a containing block; fixed uses the viewport in typical cases; sticky follows scroll constraints. Overflow controls content outside its box.

Step 1: Instructor explanation and demonstration
Create an image badge inside a relative card and an absolute badge. Test overflow and sticky header behavior.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Normal flow lays out block and inline elements. display:inline-block allows explicit sizing while staying inline. Relative positioning keeps the element in flow; absolute positioning removes it from normal flow and typically uses a positioned ancestor. Sticky requires a scroll context and inset such as top; fixed usually attaches to the viewport. z-index works within stacking contexts, so a huge number cannot always cross an ancestor's context. overflow:auto creates scrollbars only if needed. display:none removes content from layout and accessibility exposure; visibility:hidden hides but reserves space.

Example (copy into the indicated file or tool)
```
.badge-card { position: relative; }
.badge { position: absolute; inset-block-start: 8px; inset-inline-end: 8px; }
.site-header { position: sticky; top: 0; z-index: 10; }
.scroll-area { max-height: 180px; overflow: auto; }
.hidden { display: none; }
```

Illustrated example: Display, positioning and overflow — Example / starting point: .badge-card { position: relative; }; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Place a badge in a card and remove position:relative to see why its position changes. Check sticky header while scrolling. Do not use absolute positioning for entire layouts, and never hide accessibility content accidentally to fix overflow.

Question: Does an absolutely positioned item occupy its original place in normal flow?
Answer: No; it is removed from normal flow.

Try it yourself
Build a card with a badge and a sticky section heading without obscuring text.

Quick knowledge check
Question: What establishes the common containing block for an absolute child?
Answer: A positioned ancestor

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/CSS/position
https://developer.mozilla.org/en-US/docs/Web/CSS

### 15. Backgrounds, borders and interaction states
Learning outcome
Backgrounds may be solid, gradients or images. Borders, radius and shadows distinguish surfaces. :hover, :focus-visible and :active indicate interaction; do not remove visible keyboard focus. Transitions interpolate compatible changes.

Step 1: Instructor explanation and demonstration
Style a button with hover and focus-visible, a rounded card and a gradient header. Respect reduced-motion preference.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
A border defines an edge; border-radius rounds corners; a shadow can suggest elevation. Gradients are background images. Hover is not available on all touch devices, focus-visible helps keyboard users, active shows pressing. Transitions interpolate values; transform changes how a box is rendered without changing normal flow. Keyframes can define a multi-stage animation, but keep motion purposeful and support reduced motion. For a disabled control, ensure the actual HTML disabled attribute reflects behavior, not just a faded color.

Example (copy into the indicated file or tool)
```
.button { color: #fff; background: #a84208; border: 0; border-radius: .5rem; padding: .8rem 1rem; transition: background-color .18s, transform .18s; }
.button:hover { background: #793107; }
.button:focus-visible { outline: 3px solid #1d4ed8; outline-offset: 3px; }
.button:active { transform: translateY(1px); }
@media (prefers-reduced-motion: reduce) { .button { transition: none; } }
.hero { background: linear-gradient(120deg, #fff, #ffecd9); }
```

Illustrated example: Backgrounds, borders and interaction states — Example / starting point: .button { color: #fff; background: #a84208; border: 0; border-radius: .5rem; paddi…; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Use a real button with class button. Hover, tab and press it; test reduced motion in DevTools. Avoid removing outline with no replacement. Add a subtle transition to a card and compare it with an overdone continuous animation.

Question: Why is hover alone insufficient?
Answer: Touch and keyboard users may not trigger hover; provide focus and clear default states.

Try it yourself
Make a reusable button and card, then operate the button using keyboard navigation.

Quick knowledge check
Question: Which state helps show keyboard focus?
Answer: :focus-visible

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/CSS/CSS_transitions/Using_CSS_transitions
https://developer.mozilla.org/en-US/docs/Web/CSS

## 04 · CSS layouts and responsive web design (2 weeks)

### 16. Flexbox foundations
Learning outcome
Flexbox arranges items along one main axis. Set display:flex, flex-direction, gap, justify-content and align-items. Wrapping allows items to move to the next line. flex-grow and shrink control distribution.

Step 1: Instructor explanation and demonstration
Create a navigation bar and a row of cards; switch from row to column and test gap.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Flexbox lays items along a main axis; flex-direction sets that axis, and cross axis is perpendicular. justify-content distributes along the main axis, align-items aligns across it. gap separates children. flex:1 1 220px means grow factor 1, shrink factor 1 and preferred base 220px. wrap allows new rows instead of squeezing all items. Use flex for navigation and single-dimensional card rows. Avoid reordering meaningful items with order because keyboard and reading sequence generally follow document order.

Example (copy into the indicated file or tool)
```
.nav { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; }
.links { display: flex; gap: .75rem; flex-wrap: wrap; }
.card-row { display: flex; flex-wrap: wrap; gap: 1rem; }
.card-row > article { flex: 1 1 220px; min-width: 0; }
```

Illustrated example: Flexbox foundations — Example / starting point: .nav { display: flex; flex-wrap: wrap; align-items: center; justify-content: space…; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Create three articles in card-row and shrink the viewport. Add a long title and see why min-width:0 may matter. Switch flex-direction to column and observe the axes change.

Question: What does flex-wrap: wrap do?
Answer: Allows items to flow onto additional flex lines.

Try it yourself
Create a flexible header and centered card without absolute positioning.

Quick knowledge check
Question: Which property sets spacing between flex items?
Answer: gap

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/CSS/CSS_flexible_box_layout
https://developer.mozilla.org/en-US/docs/Web/CSS

### 17. CSS Grid
Learning outcome
Grid controls rows and columns. Use grid-template-columns, fr units, repeat, minmax and gap. Grid is suitable for two-dimensional arrangements; Flexbox is often useful inside a grid item.

Step 1: Instructor explanation and demonstration
Build a three-column gallery and compare repeat(3,1fr) with repeat(auto-fit,minmax(180px,1fr)).

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Grid defines tracks along both axes. fr distributes available space; repeat reduces repetition; minmax defines track constraints. auto-fit creates as many fitting columns as possible and collapses unused tracks. min(100%,220px) lets the minimum shrink to fit very narrow containers. Use grid-column for intentional spanning; do not make a visual layout that conflicts with semantic reading order. Grid and Flexbox complement each other: grid can position cards while flex aligns a card's internal contents.

Example (copy into the indicated file or tool)
```
.gallery { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr)); gap: 1rem; }
.feature { display: grid; grid-template-columns: 1fr; gap: 1rem; }
@media (min-width: 48rem) { .feature { grid-template-columns: 2fr 1fr; } }
```

Illustrated example: CSS Grid — Example / starting point: .gallery { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%,…; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Insert five articles into gallery and test at several widths. Add a featured block that spans two columns only when room permits. Inspect the grid overlay. Avoid a fixed three-column grid that overflows at 320px.

Question: What does 1fr mean?
Answer: A share of the available free space in a grid track.

Try it yourself
Create a gallery that fits narrow and wide containers without overflow.

Quick knowledge check
Question: Which layout is designed for rows and columns together?
Answer: CSS Grid

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/CSS/CSS_grid_layout
https://developer.mozilla.org/en-US/docs/Web/CSS

### 18. Media queries and mobile-first design
Learning outcome
Start with narrow-screen styles and enhance at larger widths using min-width media queries. Breakpoints should reflect content needs, not specific phones. Include a viewport meta tag; avoid fixed-width layouts.

Step 1: Instructor explanation and demonstration
Make a one-column card list expand to two then three columns at chosen breakpoints. Use browser responsive mode.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Responsive design adapts to available space. Mobile-first means the unqualified rule handles narrow screens and min-width queries enhance it. Choose breakpoints where the content needs change, not from a fixed device list. The viewport meta element aligns mobile CSS pixels to the device viewport. Use flexible widths, images and text; media queries can also react to user preferences. Container queries respond to an individual container and are a useful later extension, not a replacement for basic responsive design.

Example (copy into the indicated file or tool)
```
<meta name="viewport" content="width=device-width, initial-scale=1">
.layout { display: grid; grid-template-columns: 1fr; gap: 1rem; }
@media (min-width: 40rem) { .layout { grid-template-columns: repeat(2, 1fr); } }
@media (min-width: 64rem) { .layout { grid-template-columns: repeat(3, 1fr); } }
```

Illustrated example: Media queries and mobile-first design — Example / starting point: <meta name="viewport" content="width=device-width, initial-scale=1">; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
In DevTools, test 320, 375, 768 and 1280 CSS pixels. Increase text size and rotate orientation. Check actual device if available. Avoid designing at one desktop width and shrinking the entire page with zoom.

Question: What controls when the second grid column appears?
Answer: The min-width media query, here 40rem.

Try it yourself
Test at 320, 768 and 1280 CSS pixels and document the layout changes.

Quick knowledge check
Question: What is mobile-first CSS?
Answer: Base small-screen rules enhanced for wider screens

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://web.dev/learn/design
https://developer.mozilla.org/en-US/docs/Web/CSS

### 19. Responsive images and fluid sizing
Learning outcome
Use max-width:100%, height:auto and appropriate intrinsic dimensions to avoid overflow and layout shifts. srcset and sizes help browsers select image resources. object-fit controls cropping; clamp can make spacing or typography fluid.

Step 1: Instructor explanation and demonstration
Resize a hero image, compare cover and contain, and inspect image size in Network.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
The srcset lists candidate resources with intrinsic widths; sizes tells the browser the intended display width. The browser chooses based on layout and pixel density. All image files must actually exist and share the same content/aspect ratio for width descriptors. picture can provide art direction or alternative formats. width and height reserve space; object-fit:cover crops, contain shows the whole image. Use lazy loading for noncritical offscreen images, not automatically on the prominent hero. SVG is useful for scalable icons; ensure accessible labeling.

Example (copy into the indicated file or tool)
```
<img src="images/hero-800.jpg" srcset="images/hero-480.jpg 480w, images/hero-800.jpg 800w, images/hero-1200.jpg 1200w" sizes="(min-width: 800px) 50vw, 100vw" alt="A desk with a laptop" width="800" height="450">
img { max-width: 100%; height: auto; }
.thumbnail { aspect-ratio: 4 / 3; object-fit: cover; width: 100%; }
.container { width: min(100% - 2rem, 70rem); margin-inline: auto; }
```

Illustrated example: Responsive images and fluid sizing — Example / starting point: <img src="images/hero-800.jpg" srcset="images/hero-480.jpg 480w, images/hero-800.j…; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Create or use sample images at the three declared widths. Inspect the chosen request in Network after resizing and reloading (cache can affect choices). Check cropping and text at narrow widths. Do not stretch an image with incompatible fixed height and width.

Question: Why supply intrinsic width and height?
Answer: They help reserve layout space before the image loads.

Try it yourself
Make a hero and gallery responsive without distorted images.

Quick knowledge check
Question: Which declaration helps an image retain its proportions?
Answer: height:auto

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/Core/Structuring_content/HTML_images
https://developer.mozilla.org/en-US/docs/Web/CSS

### 20. Navigation and responsive page patterns
Learning outcome
Navigation must stay usable on narrow screens and with keyboard input. A button can control an expandable menu; state should be communicated with aria-expanded when interactive. Use readable spacing and avoid hiding important actions.

Step 1: Instructor explanation and demonstration
Build a responsive navigation layout with a simple wrap fallback. Sketch a mobile menu for later JavaScript enhancement.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
A navigation region is a collection of links. For a beginner, a wrapping layout is reliable before JavaScript is taught. Use clear labels, adequate touch target spacing and visible focus. If a collapsed menu is added later, use a real button, aria-controls referencing its target ID, aria-expanded reflecting open state, and hide/show behavior that keeps keyboard focus usable. Do not add a nonfunctional hamburger button to the static page. Progressive enhancement means essential navigation works even before optional scripts execute.

Example (copy into the indicated file or tool)
```
<header><a href="index.html">Studio</a><nav aria-label="Main"><ul><li><a href="services.html">Services</a></li><li><a href="contact.html">Contact</a></li></ul></nav></header>
header { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 1rem; }
nav ul { display: flex; flex-wrap: wrap; gap: 1rem; list-style: none; padding: 0; }
/* Later interactive toggle: <button type="button" aria-controls="menu" aria-expanded="false">Menu</button> */
```

Illustrated example: Navigation and responsive page patterns — Example / starting point: <header><a href="index.html">Studio</a><nav aria-label="Main"><ul><li><a href="ser…; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Resize the header to a phone width; ensure each link can still be selected. Tab through the links. Draw a collapsed menu's open/closed state, then implement the toggle in the DOM module. Check that long navigation text wraps rather than clipping.

Question: Should a nonfunctional hamburger icon be used as the only navigation?
Answer: No; essential navigation must remain available.

Try it yourself
Create header, hero, card section and footer that fit a phone screen.

Quick knowledge check
Question: Which is preferable for a menu toggle?
Answer: A real button

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://www.w3.org/WAI/tutorials/menus/
https://developer.mozilla.org/en-US/docs/Web/CSS

### 21. Responsive layout debugging
Learning outcome
Test actual content, long text and different viewport widths. Inspect computed dimensions, overflow and layout grids. Use min-width:0 on flex/grid children where necessary and avoid relying on horizontal scrolling.

Step 1: Instructor explanation and demonstration
Find and fix an overflowing card, a fixed-width image and an excessively long link.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Overflow often comes from a rigid width, unbreakable text, default minimum flex/grid sizing or a large image. Compare scrollWidth and innerWidth, inspect suspicious elements, and toggle declarations one at a time. Use outline temporarily to see edges; do not hide overflow globally because it can conceal inaccessible content. Test long translated text, zoom, keyboard focus and real mobile interactions. Browser device emulation approximates viewport conditions but does not replace physical-device testing.

Example (copy into the indicated file or tool)
```
/* Intentionally problematic */
.card { width: 500px; }
/* Repair */
.card { width: min(100%, 500px); min-width: 0; overflow-wrap: anywhere; }
img { max-width: 100%; height: auto; }
/* Console diagnostic */
console.log(document.documentElement.scrollWidth, window.innerWidth);
```

Illustrated example: Responsive layout debugging — Example / starting point: /* Intentionally problematic */; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Break a card with a long URL and a fixed width. Repair both and record before/after screenshots. Inspect the layout at four widths and check that all controls remain reachable.

Question: Why is overflow-x:hidden on body not a universal fix?
Answer: It can hide the actual layout defect and cut off content.

Try it yourself
Deliver a responsive landing page with no unexpected horizontal scroll.

Quick knowledge check
Question: What helps locate the cause of an overflow?
Answer: Inspect element dimensions in DevTools

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://web.dev/learn/design
https://developer.mozilla.org/en-US/docs/Web/CSS

## 05 · UI/UX and modern web design principles (1 week)

### 22. User needs, visual hierarchy and design brief
Learning outcome
UI is the interface; UX concerns how people experience using it. Start with a user goal, audience and task flow. Visual hierarchy uses size, contrast, placement and space to show importance.

Step 1: Instructor explanation and demonstration
Analyze a fictional business homepage; identify the main action and simplify its hierarchy.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
UI describes the controls and appearance; UX includes the complete path toward a goal, including confusion, delays and success. Identify the user's task before selecting colors. Prioritize content by size, contrast, proximity and position; use one clear primary action with secondary actions visually quieter. Keep design choices tied to actual user needs rather than assuming every visitor behaves identically. Ask a learner to explain their decision to a nontechnical person and accept constructive feedback.

Example (copy into the indicated file or tool)
```
Design brief example
Audience: local small-business owners
Task: understand website service and request a quote
Main action: Request a quote
Pages: Home, Services, About, Contact
Acceptance: visitor finds price/contact information on phone within 30 seconds in a practice test
```

Illustrated example: User needs, visual hierarchy and design brief — Example / starting point: Design brief example; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Compare a cluttered homepage with one clear headline, supporting text and action. Ask a partner to identify the purpose without explanation. Record observations, not invented user feedback. Avoid excessive animations or styling that distracts from task completion.

Question: What should a primary call to action communicate?
Answer: The useful next action a user can take.

Try it yourself
Write a short brief for a local business with audience, goal, pages and primary call to action.

Quick knowledge check
Question: What should drive a design brief?
Answer: User needs and goals

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/curriculum/core/design-for-developers/
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 23. Wireframes, typography and design systems
Learning outcome
Wireframes describe arrangement before polish. Use a consistent spacing scale, typography hierarchy, reusable components and a restrained palette. Figma or paper can support a simple mobile-first wireframe.

Step 1: Instructor explanation and demonstration
Sketch a homepage on paper or in Figma; define a button, card and input pattern.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
A wireframe maps placement and content hierarchy without detailed decoration. A mockup adds appearance; a prototype adds simulated interactions. A design system captures tokens (colors, spacing, typography) and reusable components with consistent behavior. Figma is optional; a paper sketch is sufficient. Begin with mobile and then define wider layouts. A design handoff should specify states (default, hover, focus, error, disabled) and how content changes, not just a screenshot.

Example (copy into the indicated file or tool)
```
Wireframe: mobile
[Logo] [Menu]
[Headline + supporting text]
[Primary button]
[Service cards]
[Contact information]
:root { --space: 1rem; --radius: .75rem; --brand: #a84208; }
.card { padding: var(--space); border-radius: var(--radius); }
.primary { background: var(--brand); color: white; }
```

Illustrated example: Wireframes, typography and design systems — Example / starting point: Wireframe: mobile; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Draw the mobile wireframe, then move service cards into columns for desktop. Define 4, 8, 16 and 24px spacing steps. Compare the rendered card with the sketch and explain any deviation. Do not spend the whole session decorating a wireframe.

Question: What is the difference between a token and a component?
Answer: A token is a reusable design value; a component is a reusable UI unit.

Try it yourself
Create mobile and desktop wireframes and a simple component style sheet.

Quick knowledge check
Question: What is a wireframe mainly for?
Answer: Planning structure and user flow

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://web.dev/learn/design
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 24. Accessible, usable interface design
Learning outcome
Readable contrast, descriptive labels, visible focus, meaningful heading order and comfortable targets improve usability. Color should not be the only state indicator. Use real content and test a user task.

Step 1: Instructor explanation and demonstration
Review a sample form for labels, contrast and focus. Ask a partner to find a service and contact link.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Accessibility means people with different abilities and input methods can use the interface. WCAG organizes requirements around perceivable, operable, understandable and robust content. Use native controls, meaningful labels, proper headings and alternatives for informative images. Contrast targets generally include 4.5:1 for normal text under WCAG AA, with exceptions for large text and specific contexts. Give errors in text and associate instructions using aria-describedby where appropriate. Avoid ARIA when native HTML already gives the required semantics. A simple user test can reveal navigation confusion that automated audits miss.

Example (copy into the indicated file or tool)
```
<label for="name">Your name</label>
<input id="name" name="name" aria-describedby="name-help" required>
<p id="name-help">Use the name you want us to address you by.</p>
<button type="submit">Continue</button>
/* Keyboard focus */
button:focus-visible, input:focus-visible { outline: 3px solid #1d4ed8; outline-offset: 2px; }
```

Illustrated example: Accessible, usable interface design — Example / starting point: <label for="name">Your name</label>; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Tab and Shift+Tab through the form, submit it empty, and check instructions and focus. Test zoom and contrast. If a user cannot identify a control without color, add a text or icon indicator with accessible naming.

Question: What does aria-describedby provide?
Answer: Additional descriptive information associated with a control.

Try it yourself
Revise a wireframe after a simple usability test and explain three improvements.

Quick knowledge check
Question: How should a required error be communicated?
Answer: Text and visible state, not color alone

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://www.w3.org/WAI/tutorials/forms/
https://developer.mozilla.org/en-US/docs/Learn_web_development/

## 06 · HTML and CSS website project (1 week)

### 25. Project planning and content
Learning outcome
Translate a brief into a sitemap, page sections, asset list and acceptance criteria. Scope a realistic small website. Use original or licensed media and fictional business details.

Step 1: Instructor explanation and demonstration
Plan a three-page service website and write acceptance criteria: navigation, responsive cards, form labels and readable content.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
A project brief defines goals, scope, deliverables and constraints. A sitemap describes relationships among pages; a wireframe describes each page layout. Write content before implementing details, and use authorized images with filenames and license notes. An acceptance criterion should be testable (for example, 'all nav links resolve') rather than vague ('looks nice'). Define what is outside scope: no live payments, actual form delivery or client data without a backend.

Example (copy into the indicated file or tool)
```
Project folder
index.html
about.html
services.html
contact.html
css/style.css
images/
README.md
Acceptance criteria: all four pages link correctly; contact form is labeled; no unintended horizontal scrolling at 320px; source is organized.
```

Illustrated example: Project planning and content — Example / starting point: Project folder; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Create a checklist with each page and its sections. Set up the folder, wireframe and README. Review the brief with the instructor before building. Avoid building features not requested simply because a template includes them.

Question: What should a good acceptance criterion allow?
Answer: A reviewer can check objectively whether the requirement is met.

Try it yourself
Submit sitemap, wireframe and organized project folders.

Quick knowledge check
Question: Why define acceptance criteria?
Answer: To verify the finished work

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/curriculum/core/design-for-developers/
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 26. Build and refine the website
Learning outcome
Create semantic pages, shared CSS, responsive layouts and consistent reusable styles. Separate structure from appearance and inspect each section as it is built.

Step 1: Instructor explanation and demonstration
Implement a header, hero, services grid and contact page with flexbox/grid.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Build the semantic HTML for each page first. Link one stylesheet for shared design tokens and components, then add responsive rules only when needed. Use a link for navigation and a button for actions. Build one section at a time, refresh, inspect and verify before adding another. Apply the same navigation and footer patterns across pages. Keep source readable; avoid copying huge template frameworks you cannot explain.

Example (copy into the indicated file or tool)
```
<main class="container"><section class="hero"><h1>Build your online presence</h1><p>Responsive websites for small businesses.</p><a class="primary" href="contact.html">Request a quote</a></section><section><h2>Services</h2><div class="gallery"><article class="card"><h3>Design</h3><p>Mobile-first pages.</p></article><article class="card"><h3>Support</h3><p>Website maintenance.</p></article></div></section></main>
.container { width: min(100% - 2rem, 70rem); margin-inline: auto; }
.gallery { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr)); gap: 1rem; }
```

Illustrated example: Build and refine the website — Example / starting point: <main class="container"><section class="hero"><h1>Build your online presence</h1><…; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Implement all four pages using the earlier brief, then test the mobile layout before desktop. Check image paths and text contrast. Add the contact form from Lesson 08 but label it as a demo until a backend is configured.

Question: Why keep a shared CSS file?
Answer: Changes to common components can apply consistently across pages.

Try it yourself
Complete the site and demonstrate mobile and desktop navigation.

Quick knowledge check
Question: Which supports consistent styling across pages?
Answer: A shared stylesheet

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://web.dev/learn/design
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 27. Project review and presentation
Learning outcome
Review against requirements, validate links, inspect responsive layout, check keyboard access and document remaining limitations. A static contact form cannot deliver messages without a configured receiver.

Step 1: Instructor explanation and demonstration
Perform a live walkthrough, test at several widths, review source and fix two issues.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
A professional review compares behavior to acceptance criteria, not just screenshots. Test common tasks as a visitor, including loading pages through navigation, reaching contact details and using the form. Use the HTML validator, Console, Network and responsive tools to identify defects. Separate a confirmed fix from a remaining limitation. A static form may validate but cannot deliver a message without a receiving service; never imply that it does.

Example (copy into the indicated file or tool)
```
Review checklist
[ ] Every navigation link works
[ ] One main heading per page
[ ] Forms have visible labels
[ ] Keyboard focus is visible
[ ] No unexpected horizontal scroll at 320px
[ ] No broken assets or console errors
[ ] Demo form limitation is documented
[ ] README describes source and testing
```

Illustrated example: Project review and presentation — Example / starting point: Review checklist; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Ask the learner to present the site for five minutes and modify one component without copying. Record at least two defects, reproduce and fix them. Save the reviewed project as a portfolio artifact.

Question: How can a reviewer verify a mobile layout without guessing?
Answer: Test actual viewport widths and user tasks; inspect any overflow.

Try it yourself
Present the site and submit source files or a repository; explain your design decisions.

Quick knowledge check
Question: What should you do with a nonfunctional form backend?
Answer: Disclose the limitation and avoid claiming delivery

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/Core/Accessibility
https://developer.mozilla.org/en-US/docs/Learn_web_development/

## 07 · JavaScript fundamentals (2 weeks)

### 28. JavaScript and the console
Learning outcome
JavaScript runs instructions in the browser. Link a script with defer or use a module. console.log helps inspect values. Distinguish syntax errors from unexpected results; read the first error message.

Step 1: Instructor explanation and demonstration
Connect script.js, log a greeting and perform a calculation. Introduce and repair a syntax error.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
JavaScript executes statements and evaluates expressions. A browser console shows messages and errors and can run short experiments. Linking an external script with defer waits until HTML parsing is done before execution. JavaScript is case-sensitive; string quotes must match. A syntax error may prevent the file from running; read the first error's filename and line number. Learn the difference between a statement, expression, value and comment. Use // for line comments and /* ... */ for blocks.

Example (copy into the indicated file or tool)
```
<!-- index.html -->
<script src="script.js" defer></script>
// script.js
console.log('Hello, JavaScript');
console.log(5 + 3);
console.log(typeof 'Hello');
```

Illustrated example: JavaScript and the console — Example / starting point: <!-- index.html -->; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Open DevTools Console and verify Hello, JavaScript, 8 and string. Delete a quote to see a SyntaxError, then restore it. If nothing runs, inspect Network for a missing script file. Do not paste unknown code from strangers into the console.

Question: Why use defer for a normal external script?
Answer: It runs after HTML parsing while allowing the file to download earlier.

Try it yourself
Make three console outputs using strings and numbers.

Quick knowledge check
Question: Which console method prints a diagnostic value?
Answer: console.log

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide/Introduction
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 29. Variables, constants and data types
Learning outcome
let declares a reassignable binding; const prevents reassignment of the binding. Common values include strings, numbers, booleans, null and undefined; arrays and objects group values. typeof helps inspect types.

Step 1: Instructor explanation and demonstration
Declare a name, price and inStock flag; compare a number with a numeric string.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
A variable is a named binding. const requires an initial value and prevents reassignment of the binding; let permits reassignment. Strings hold text, numbers numeric values, booleans true/false, undefined often means no assigned value, null explicitly represents absence. BigInt and Symbol are additional primitive types. Arrays and objects are reference values; const objects can still have mutable properties. JavaScript is dynamically typed, so use clear names and validate user inputs. typeof null historically returns object, so test null explicitly.

Example (copy into the indicated file or tool)
```
const product = 'Website';
let quantity = 2;
const price = 150;
const available = true;
let note;
const missing = null;
quantity = 3;
console.log(typeof price, typeof available, typeof note);
console.log(quantity * price);
```

Illustrated example: Variables, constants and data types — Example / starting point: const product = 'Website';; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Predict number, boolean, undefined and 450. Try assigning a new value to price and observe the TypeError. Compare 10 with '10'. Use const by default when reassignment is unnecessary.

Question: Can const object properties change?
Answer: Yes, const prevents reassignment of the binding, not mutation of the object.

Try it yourself
Create variables for a fictional order and print their types.

Quick knowledge check
Question: Which declares a binding that cannot be reassigned?
Answer: const

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide/Grammar_and_types
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 30. Operators and expressions
Learning outcome
Arithmetic calculates values, comparison produces booleans, logical operators combine conditions. Prefer === for strict equality. Template literals interpolate expressions. Understand numeric conversion and NaN.

Step 1: Instructor explanation and demonstration
Calculate quantity times price and a discount; compare 5 === '5' with 5 == '5'.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Operators create expressions. + adds numbers or concatenates strings depending on operands; convert input intentionally. Arithmetic follows precedence; parentheses make intent clear. === compares without type coercion, !== tests inequality. Logical && and || short-circuit and return operands; ! converts to boolean and negates. Use nullish coalescing for defaults when only null/undefined should count as missing. Floating-point arithmetic can produce rounding errors; currency amounts should generally use minor units or deliberate decimal handling.

Example (copy into the indicated file or tool)
```
const subtotal = 3 * 150;
const discount = subtotal * 0.1;
const total = subtotal - discount;
console.log(total); // 405
console.log(5 === '5'); // false
console.log(Number('25') + 5); // 30
console.log(Number.isNaN(Number('abc'))); // true
console.log('Total: ' + total);
```

Illustrated example: Operators and expressions — Example / starting point: const subtotal = 3 * 150;; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Predict '5' + 5 and Number('5') + 5. Try empty string and invalid text with Number; validate before calculation. Change subtotal and check your result manually.

Question: What does '5' + 5 produce?
Answer: The string '55', because + concatenates when a string is involved.

Try it yourself
Write a receipt calculation with subtotal, discount and total.

Quick knowledge check
Question: Which operator tests strict equality?
Answer: ===

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide/Expressions_and_operators
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 31. Conditions and decisions
Learning outcome
if, else if and else select branches. Use logical operators to express rules and guard invalid input. A switch may suit multiple discrete values. Truthiness is not identical to equality.

Step 1: Instructor explanation and demonstration
Write a grade classification with boundary cases and test invalid values.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Conditions control which path executes. if checks an expression, else if checks another only if preceding conditions failed, and else handles the remaining case. Guard clauses return early for invalid data. Comparisons at boundaries matter: >= includes the threshold. Truthiness is useful but zero and empty string are falsey, so distinguish valid zero from missing data. switch can select among known values; include break or return where needed. A ternary expression is good for a simple two-way value, not deeply nested business rules.

Example (copy into the indicated file or tool)
```
function deliveryFee(amount) {
  if (!Number.isFinite(amount) || amount < 0) return null;
  if (amount >= 100) return 0;
  if (amount >= 50) return 5;
  return 10;
}
console.log(deliveryFee(50), deliveryFee(100), deliveryFee(-1));
```

Illustrated example: Conditions and decisions — Example / starting point: function deliveryFee(amount) {; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Test 49, 50, 99, 100, -1 and NaN. Explain each branch. The results for the printed examples are 5, 0 and null. Avoid comparing a numeric input string before deciding how to convert it.

Question: Which comparison includes the boundary 100?
Answer: amount >= 100.

Try it yourself
Create a delivery fee rule and test three inputs.

Quick knowledge check
Question: What does if evaluate?
Answer: A condition

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide/Control_flow_and_error_handling
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 32. Loops and iteration
Learning outcome
for loops use initialization, condition and update; for...of iterates iterable values. while loops repeat while a condition holds. Avoid infinite loops and test boundaries.

Step 1: Instructor explanation and demonstration
Print numbers 1 to 5; iterate a product list; accumulate a total.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Loops repeat work without duplicating code. A counted for loop initializes a variable, checks a condition and updates after each iteration. for...of reads values of an iterable such as an array; for...in enumerates property keys and is not the usual choice for array values. while is useful when the count is not known in advance. break exits the loop and continue skips to the next iteration. Track loop variables and termination. Nested loops can multiply work; choose a simple solution before optimizing.

Example (copy into the indicated file or tool)
```
for (let i = 1; i <= 5; i++) { console.log(i); }
const prices = [10, 25, 30];
let total = 0;
for (const price of prices) { total += price; }
console.log(total); // 65
let remaining = 3;
while (remaining > 0) { console.log(remaining); remaining--; }
```

Illustrated example: Loops and iteration — Example / starting point: for (let i = 1; i <= 5; i++) { console.log(i); }; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Predict the output before running. Change <= to < and compare. Test an empty array: total should stay zero. Do not run a while loop without a changing condition; stop runaway code if necessary.

Question: What is the total for an empty prices array in this example?
Answer: 0, the initial accumulator.

Try it yourself
Generate a multiplication table and calculate the total of an array.

Quick knowledge check
Question: What prevents a typical counted loop from running forever?
Answer: A terminating condition and update

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide/Loops_and_iteration
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 33. Functions, parameters and return values
Learning outcome
A function groups reusable behavior. Parameters receive inputs; return gives a result. Local variables have scope. Distinguish calling a function from referring to it.

Step 1: Instructor explanation and demonstration
Write calculateTotal(price,quantity), return the result and call it with different values.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
A function declaration defines reusable behavior, parameters are named inputs and arguments are the values passed in a call. return sends a result and stops execution; console.log merely displays a diagnostic. The default quantity is used when the argument is undefined. Arrow functions offer compact expressions but do not have their own this binding. Prefer small functions with descriptive names. A pure calculation depends on inputs and has no observable side effects, which makes tests easier.

Example (copy into the indicated file or tool)
```
function calculateTotal(price, quantity = 1) {
  if (!Number.isFinite(price) || !Number.isInteger(quantity) || price < 0 || quantity < 0) return null;
  return price * quantity;
}
const result = calculateTotal(25, 3);
const greet = name => 'Hello, ' + name;
console.log(result, greet('Student'));
```

Illustrated example: Functions, parameters and return values — Example / starting point: function calculateTotal(price, quantity = 1) {; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Call calculateTotal(25), calculateTotal(25,0), and calculateTotal(25,-1). Predict 25, 0, null. Store the result in a variable and compare it with calling a function that only logs. Explain why input validation is useful.

Question: Does console.log return the calculated number to your caller?
Answer: No; use return for a reusable result.

Try it yourself
Write three small functions for total, discount and greeting; test them with examples.

Quick knowledge check
Question: What sends a value back to the caller?
Answer: return

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide/Functions
https://developer.mozilla.org/en-US/docs/Web/JavaScript

## 08 · Intermediate JavaScript (2 weeks)

### 34. Arrays and common methods
Learning outcome
Arrays are ordered collections with zero-based indexes. push/pop mutate arrays; map transforms, filter selects and find returns a matching element. Some methods return new arrays.

Step 1: Instructor explanation and demonstration
Build a product array, map names, filter in-stock items and find one ID.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
An array is ordered, starts at index zero and has length. push and pop modify the original; map transforms each element, filter returns matching elements and find returns the first match or undefined. reduce accumulates a result; an initial value of 0 works for an empty array too. Array methods do not necessarily deep-copy nested objects. Use a unique ID to locate changing items. Explain that sort mutates the array; use a copy before sorting if original order matters.

Example (copy into the indicated file or tool)
```
const products = [{id:1,name:'Book',price:10},{id:2,name:'Bag',price:30},{id:3,name:'Pen',price:5}];
const names = products.map(p => p.name);
const affordable = products.filter(p => p.price <= 10);
const selected = products.find(p => p.id === 2);
const sum = products.reduce((acc,p) => acc + p.price, 0);
console.log(names, affordable.length, selected.name, sum);
```

Illustrated example: Arrays and common methods — Example / starting point: const products = [{id:1,name:'Book',price:10},{id:2,name:'Bag',price:30},{id:3,nam…; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Predict three names, two affordable products, Bag and 45. Filter above 100 and check the empty result. Find an absent ID and handle undefined. Do not accidentally use map for a filter operation.

Question: Which method returns only the first matching item?
Answer: find.

Try it yourself
Create a list of prices and derive those above a threshold without modifying the original.

Quick knowledge check
Question: Which method returns elements matching a condition?
Answer: filter

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript/Reference/Global_Objects/Array
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 35. Objects and nested data
Learning outcome
Objects contain named properties; access them with dot or bracket notation. Arrays of objects model real UI data. Destructuring extracts values; optional chaining handles missing properties.

Step 1: Instructor explanation and demonstration
Create an order with customer, items and status; read and update properties.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Objects store key/value properties. Dot syntax is convenient for fixed identifiers; brackets accept a computed key. Nested values require careful access; optional chaining (order.customer?.phone) avoids an exception if the intermediate value is nullish. Nullish coalescing provides a fallback. Object methods are functions stored as properties. JavaScript classes provide syntax for constructing objects with shared prototype methods; constructors initialize instance properties and new creates an instance. You do not need classes for every data object; React often uses plain objects and functions.

Example (copy into the indicated file or tool)
```
const order = { id: 101, customer: { name: 'Ada' }, items: [{name:'Design', price:100}], paid:false };
console.log(order.customer.name);
console.log(order.items[0].price);
const field = 'paid';
console.log(order[field]);
const contact = order.customer.phone ?? 'Not provided';
class Product { constructor(name, price) { this.name=name; this.price=price; } label(){ return this.name + ': ' + this.price; } }
console.log(new Product('Book', 10).label());
```

Illustrated example: Objects and nested data — Example / starting point: const order = { id: 101, customer: { name: 'Ada' }, items: [{name:'Design', price:…; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Add a second item and inspect the array of objects. Try reading order.customer?.phone. Create another Product and compare properties and methods. Avoid using dynamic untrusted property names to modify arbitrary objects.

Question: What is bracket notation useful for?
Answer: Reading or setting a property whose key is determined at runtime.

Try it yourself
Model three products and display names and prices in the console.

Quick knowledge check
Question: Which is useful for safely reading an optional nested property?
Answer: Optional chaining

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide/Working_with_objects
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 36. Scope, callbacks and higher-order functions
Learning outcome
Block scope limits let/const; closures remember lexical bindings. A callback is a function passed to another function. Arrow functions offer shorter syntax but have different this behavior.

Step 1: Instructor explanation and demonstration
Pass a callback to map and create a counter closure. Explain why a callback is not called until the receiving code uses it.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Scope determines where a binding is accessible. let and const have block scope; function parameters are local to the function. A closure retains access to its lexical environment even after the surrounding function returns. A callback is passed as a function value, then invoked by another operation. map calls the callback for each array element; event listeners call callbacks when an event occurs. Avoid accidental global variables and consider naming callbacks when the logic becomes long.

Example (copy into the indicated file or tool)
```
function makeCounter() {
  let count = 0;
  return () => { count += 1; return count; };
}
const a = makeCounter();
const b = makeCounter();
console.log(a(), a(), b()); // 1, 2, 1
const doubled = [1,2,3].map(n => n * 2);
```

Illustrated example: Scope, callbacks and higher-order functions — Example / starting point: function makeCounter() {; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Predict separate counters and inspect their behavior. Compare map(n => n * 2) with map(console.log), which has a different result. Write a higher-order function apply(value, action) that returns action(value).

Question: Why do a and b maintain different counts?
Answer: Each makeCounter call creates a separate lexical environment.

Try it yourself
Write a function accepting a transformation callback and test two transformations.

Quick knowledge check
Question: What is a callback?
Answer: A function passed for another operation to use

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide/Closures
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 37. Modern JavaScript syntax
Learning outcome
Use destructuring, spread, rest parameters, template literals and optional chaining to express common tasks. Spread makes shallow copies, not deep copies. Default parameters apply to undefined inputs.

Step 1: Instructor explanation and demonstration
Copy an object and override one property; destructure an array; use a default parameter.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Destructuring extracts object properties or array positions. Spread copies iterable items or own enumerable object properties into a new structure. Order matters: a later price overrides an earlier price. Rest collects remaining elements or arguments. Template literals can interpolate expressions using dollar-brace syntax. Spread is shallow: updated.details still references the same nested object, so copy nested objects explicitly if changing them. Use optional chaining and nullish coalescing where data can be absent, rather than hiding all errors.

Example (copy into the indicated file or tool)
```
const product = { id: 7, name: 'Bag', price: 30, details: {color:'blue'} };
const {name, price} = product;
const updated = {...product, price:35};
const [first, ...others] = [1,2,3];
const label = name + ': ' + price;
const color = product.details?.color ?? 'unknown';
```

Illustrated example: Modern JavaScript syntax — Example / starting point: const product = { id: 7, name: 'Bag', price: 30, details: {color:'blue'} };; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Verify product.price remains 30 while updated.price is 35. Modify updated.details.color and observe that the original nested object changes; then fix with details: {...product.details, color:'green'}. This becomes important for React state.

Question: Is spread a deep copy?
Answer: No; nested objects can still be shared.

Try it yourself
Build a function that creates a new updated product object without changing the original.

Quick knowledge check
Question: What does object spread normally create?
Answer: A shallow copy of enumerable own properties

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript/Reference/Operators/Destructuring
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 38. Modules and error handling
Learning outcome
ES modules use export/import and explicit file paths. Use try/catch for recoverable exceptions and throw meaningful errors. Avoid catching errors silently. Serve module projects via a local server.

Step 1: Instructor explanation and demonstration
Move calculation helpers into a separate module, import them and handle invalid numeric inputs.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Modules isolate code and declare imports/exports. Named exports are imported using braces and matching names; default exports use a different syntax. Browser module paths need the appropriate relative URL and should be served over HTTP(S) using a local development server. throw creates an exception; try/catch handles a recoverable failure; finally executes cleanup regardless of result. Catch errors when you can do something useful, not simply to silence them.

Example (copy into the indicated file or tool)
```
// math.js
export function divide(a,b) { if (b === 0) throw new Error('Cannot divide by zero'); return a/b; }
// main.js
import { divide } from './math.js';
try { console.log(divide(10,2)); console.log(divide(10,0)); } catch (error) { console.error(error.message); }
<!-- index.html -->
<script type="module" src="main.js"></script>
```

Illustrated example: Modules and error handling — Example / starting point: // math.js; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Create math.js and main.js and run through a local server. Confirm 5 followed by the error message. Deliberately break the import path and inspect Network/Console. Do not paste the HTML script tag into the JS file.

Question: Why use a local server for browser modules?
Answer: Browser security and module-loading rules can prevent loading modules reliably from file: URLs.

Try it yourself
Create two modules with named exports and clear error messages.

Quick knowledge check
Question: Which keyword exposes a module binding?
Answer: export

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide/Modules
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 39. Problem solving and debugging
Learning outcome
Break a problem into inputs, outputs, rules and edge cases. Use pseudocode, small functions, console inspection and breakpoints. Verify with examples instead of trusting an apparent correct result.

Step 1: Instructor explanation and demonstration
Trace a shopping cart calculation with breakpoints and test zero, negative and decimal inputs.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Start with an input/output example, then define assumptions and edge cases. Here prices are integer minor units and quantity should be a nonnegative integer; add validation for real data. Pseudocode: initialize total, visit each item, add price times quantity, return. A breakpoint pauses execution so you can examine local variables, call stack and the current line. console.assert reports failed expectations. A bug report should include steps, expected result, actual result and relevant error information, without leaking private data.

Example (copy into the indicated file or tool)
```
function cartTotal(items) {
  return items.reduce((sum,item) => sum + item.priceMinor * item.qty, 0);
}
console.assert(cartTotal([]) === 0, 'Empty cart');
console.assert(cartTotal([{priceMinor:250,qty:2}]) === 500, 'Two items');
console.assert(cartTotal([{priceMinor:199,qty:3}]) === 597, 'Minor-unit arithmetic');
```

Illustrated example: Problem solving and debugging — Example / starting point: function cartTotal(items) {; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Test empty array, zero quantity, two products and invalid negative data. Add a validation guard and use a debugger breakpoint inside reduce. Do not change multiple things randomly; isolate the smallest failing case.

Question: Why calculate currency in minor units?
Answer: Integer minor units help avoid common floating-point rounding problems.

Try it yourself
Solve a simple cart total challenge and provide five test cases.

Quick knowledge check
Question: What is an edge case?
Answer: An input near a boundary or unusual condition

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/Core/Scripting/What_went_wrong
https://developer.mozilla.org/en-US/docs/Web/JavaScript

## 09 · DOM manipulation and browser events (1 week)

### 40. DOM selection and content updates
Learning outcome
The DOM is the browser's object representation of HTML. querySelector selects an element; textContent safely sets plain text. createElement builds nodes. Avoid inserting untrusted HTML through innerHTML.

Step 1: Instructor explanation and demonstration
Select a heading, change textContent and append a list item using createElement.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
The document object represents the loaded page. querySelector returns the first matching element or null; querySelectorAll returns a collection. createElement creates a node, textContent sets literal text and append inserts it into the tree. classList can add/remove/toggle CSS classes. Use textContent for untrusted strings rather than innerHTML, which parses HTML and can introduce injection risk. Read the DOM after it exists: scripts at the end of body or deferred scripts are appropriate.

Example (copy into the indicated file or tool)
```
<ul id="services"></ul>
<script>
const services = ['Design','Hosting','Support'];
const list = document.querySelector('#services');
for (const service of services) { const li = document.createElement('li'); li.textContent = service; list.append(li); }
</script>
```

Illustrated example: DOM selection and content updates — Example / starting point: <ul id="services"></ul>; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Change the array and reload. Add an item containing <b>text</b> and confirm it displays literally, not as injected markup. Try a wrong selector and guard against null. Use DevTools Elements to inspect new list items.

Question: Why might querySelector return null?
Answer: No matching element exists at the time of selection.

Try it yourself
Build a dynamic list from an array and inspect the resulting DOM.

Quick knowledge check
Question: Which property safely displays a user-provided plain string?
Answer: textContent

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/API/Document_Object_Model
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 41. Events, forms and validation
Learning outcome
addEventListener registers an event handler. click, input and submit respond to interaction. preventDefault can stop a form's default navigation. Validate for usability; server validation is still required for real submissions.

Step 1: Instructor explanation and demonstration
Build a counter and a form with a submit handler that displays a local confirmation.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
An event represents an occurrence such as input, click or submit. addEventListener registers a callback and receives an event object. preventDefault stops default behavior, such as a form navigating away. Handle submit rather than only click so pressing Enter works. Validate both browser constraints and business rules such as whitespace-only input. role="status" can announce dynamic nonurgent feedback. Event bubbling allows a parent to handle events from its children; distinguish event.target from event.currentTarget. For production data, validate on the server as well.

Example (copy into the indicated file or tool)
```
<form id="task-form"><label for="task">Task</label><input id="task" required><button type="submit">Add task</button></form>
<p id="status" role="status"></p>
<script>
const form = document.querySelector('#task-form');
form.addEventListener('submit', event => {
  event.preventDefault();
  const task = document.querySelector('#task').value.trim();
  document.querySelector('#status').textContent = task ? 'Added: ' + task : 'Enter a task.';
  if (task) form.reset();
});
</script>
```

Illustrated example: Events, forms and validation — Example / starting point: <form id="task-form"><label for="task">Task</label><input id="task" required><butt…; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Submit an empty field, spaces only and valid text using mouse and keyboard. Confirm feedback is shown without a page reload. Add a button with type="button" and a click listener to clear the status. Do not assume preventing default alone is validation.

Question: Why listen for submit on the form rather than just click on the button?
Answer: It also handles keyboard and other form submission mechanisms.

Try it yourself
Make a to-do form with empty-input validation and keyboard submission.

Quick knowledge check
Question: Which event is useful for handling an entire form submission?
Answer: submit

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/API/EventTarget/addEventListener
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 42. Interactive website project
Learning outcome
Separate state, rendering and events. Keep a single source of truth for a list. Add, remove and filter items; use event delegation when suitable. Manage empty states and keyboard usability.

Step 1: Instructor explanation and demonstration
Build a to-do list using an array and a render function; add delete and completed states.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
State is the data representing the application now. A render function derives visible nodes from state, and event handlers update state then render again. Stable identifiers distinguish tasks even if labels match. A complete task app needs add, remove, toggle, filter, empty state and meaningful labels. This small example implements toggle; extend it with the form from the previous lesson. For many items, consider event delegation and preserve focus on the intended element after rerendering.

Example (copy into the indicated file or tool)
```
<ul id="tasks"></ul>
<script>
let tasks = [{id:1,text:'Learn HTML',done:false}];
const list = document.querySelector('#tasks');
function render(){ list.replaceChildren(); for(const task of tasks){ const li=document.createElement('li'); const button=document.createElement('button'); button.type='button'; button.textContent=task.done?'Undo':'Complete'; button.addEventListener('click',()=>{tasks=tasks.map(t=>t.id===task.id?{...t,done:!t.done}:t);render();}); li.append(document.createTextNode(task.text+' '),button);list.append(li); } }
render();
</script>
```

Illustrated example: Interactive website project — Example / starting point: <ul id="tasks"></ul>; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Add two tasks with distinct IDs, remove one, filter completed tasks and check empty state. Test with keyboard and repeated clicks. Do not rely on array indexes as permanent identity if items can be reordered.

Question: Why separate state and rendering?
Answer: The interface can consistently reflect one source of truth instead of scattered DOM mutations.

Try it yourself
Create a working task manager and explain its state and events.

Quick knowledge check
Question: What should rendering derive from?
Answer: Application state

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Learn_web_development/Core/Scripting
https://developer.mozilla.org/en-US/docs/Learn_web_development/

## 10 · APIs, asynchronous JavaScript and browser storage (1 week)

### 43. HTTP, JSON and asynchronous operations
Learning outcome
HTTP methods express requests; status codes indicate outcomes. JSON represents structured data. Promises represent eventual results; async/await makes promise-based code easier to read. A fetch can resolve even when HTTP returns an error.

Step 1: Instructor explanation and demonstration
Fetch a public practice endpoint or a local JSON file; check response.ok and parse JSON. Explain loading and error states.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
HTTP requests have methods, headers and potentially a body; responses have status codes and data. JSON uses double-quoted property names/strings and does not allow trailing commas or comments. A Promise may fulfill or reject; await pauses the async function until a promise settles, not the entire browser. fetch usually fulfills on HTTP 404/500, so check response.ok; network failures reject. response.json() also returns a promise and can fail for invalid JSON. Serve the project locally; fetch on file: is unreliable.

Example (copy into the indicated file or tool)
```
// data.json: [{"id":1,"name":"Design"}]
async function loadServices(){
  try { const response=await fetch('./data.json'); if(!response.ok) throw new Error('HTTP '+response.status); const data=await response.json(); console.log(data); }
  catch(error){ console.error('Unable to load services:',error.message); }
}
loadServices();
```

[[visual|HTTP, JSON and asynchronous operations|Example / starting point|// data.json: [{"id":1,"name":"Design"}]|Verification|Run, inspect and explain the result]]

Step 4: Test, debug and improve
Create data.json and use a local server. Observe the Network response; rename data.json for a 404 and restore it. Then add invalid JSON and check catch. Show a loading message before the request and replace it in finally.

Question: Does fetch automatically reject on HTTP 404?
Answer: Usually no; check response.ok or the status code.

Try it yourself
Load sample data and handle success, empty and failed responses.

Quick knowledge check
Question: What should you check before treating fetch as successful?
Answer: response.ok

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/API/Fetch_API/Using_Fetch
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 44. API integration and safe data handling
Learning outcome
Build UI from API data, handle slow networks and invalid responses, and understand CORS as browser policy. Never embed privileged API keys in front-end code. Use authorized public endpoints or mock data.

Step 1: Instructor explanation and demonstration
Create a search interface using a public no-secret endpoint or mock JSON. Add a loading message and error retry.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
An API is a defined interface through which software requests data or operations. Design success, loading, empty and error states. Validate data before rendering it. Query parameters may be encoded using URLSearchParams; never put private information or secret keys into URLs. CORS is enforced by browsers based on the server's allowed origins; it is not solved safely by disabling browser security. Use local mock data or an authorized public endpoint, and proxy secret-bearing requests through a secure backend. For live search, debounce input or cancel stale requests with AbortController.

Example (copy into the indicated file or tool)
```
async function searchServices(query){
  const response=await fetch('./data.json');
  if(!response.ok) throw new Error('Request failed');
  const items=await response.json();
  if(!Array.isArray(items)) throw new Error('Unexpected data');
  return items.filter(item=>item&&typeof item.name==='string'&&item.name.toLowerCase().includes(query.toLowerCase()));
}
// Use a local JSON file with sample items; no API key needed.
```

Illustrated example: API integration and safe data handling — Example / starting point: async function searchServices(query){; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Create an input and results list; call the search function and render names with textContent. Simulate a missing file and show Retry. Test empty query and no matches. Do not deploy a privileged API key in JavaScript or a Vite public variable.

Question: Why validate JSON received from an API?
Answer: External data can be malformed or differ from the expected shape.

Try it yourself
Build a searchable results list with loading, empty and error states.

Quick knowledge check
Question: Where should privileged API credentials live?
Answer: A protected server-side environment

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/API/Fetch_API
https://developer.mozilla.org/en-US/docs/Web/JavaScript

### 45. Local storage and data project
Learning outcome
localStorage stores strings by origin; JSON.stringify/parse serializes objects. sessionStorage lasts for a tab session. Storage is not an appropriate place for secrets or sensitive records. Handle missing or malformed saved data.

Step 1: Instructor explanation and demonstration
Persist the task list, reload, recover from invalid JSON and add a clear-data action.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
localStorage holds string key/value data within an origin and can persist across browser restarts; private mode, quota and storage clearing can change availability. sessionStorage is scoped to a tab session. Serialize arrays/objects using JSON.stringify and parse carefully. Avoid storing secrets, passwords or sensitive customer records: scripts running on the origin can read storage. Storage is not a backend and does not synchronize across users or devices. For larger structured offline data, IndexedDB is a later option.

Example (copy into the indicated file or tool)
```
const key = 'frontend-training-tasks-v1';
function saveTasks(tasks){ try { localStorage.setItem(key,JSON.stringify(tasks)); } catch(e){ console.warn('Storage unavailable'); } }
function loadTasks(){ try { const raw=localStorage.getItem(key); const value=raw?JSON.parse(raw):[]; return Array.isArray(value)?value.filter(t=>t&&typeof t.text==='string'):[]; } catch(e){ return []; } }
function clearTasks(){ localStorage.removeItem(key); }
```

Illustrated example: Local storage and data project — Example / starting point: const key = 'frontend-training-tasks-v1';; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Integrate saveTasks after state changes and loadTasks at initialization. Refresh; verify tasks persist. Insert invalid JSON using DevTools Application storage and confirm graceful recovery. Clear only the application's key, not unrelated data.

Question: What type does localStorage.getItem return?
Answer: A string, or null when the key is absent.

Try it yourself
Extend the task manager with persistence and an explicit reset.

Quick knowledge check
Question: Why avoid storing sensitive tokens in localStorage?
Answer: Scripts on the origin can access it

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/docs/Web/API/Web_Storage_API
https://developer.mozilla.org/en-US/docs/Web/JavaScript

## 11 · Git, GitHub and deployment (1 week)

### 46. Version control and Git workflow
Learning outcome
Git tracks snapshots of files. A repository has a working tree, staging area and commit history. git status, add, commit, log and diff help manage changes. Use .gitignore for generated files and secrets.

Step 1: Instructor explanation and demonstration
Initialize a practice repository, stage and commit a small site, then inspect the diff after editing.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Git manages a local history of snapshots. The working tree is your current files, staging area selects changes for the next commit, and repository stores commits. git status describes staged and unstaged work; git diff shows unstaged changes, git diff --cached staged changes. Commit meaningful units of work and descriptive messages. Configure user.name and user.email for practice; choose a privacy-protecting email if desired. .gitignore keeps untracked generated files or secrets out, but does not remove already committed secrets. Learn version control early and use it for the capstone.

Example (copy into the indicated file or tool)
```
git init
git status
git add index.html style.css
git diff --cached
git commit -m "Build first page"
git log --oneline
# .gitignore example:
node_modules/
dist/
.env
```

Illustrated example: Version control and Git workflow — Example / starting point: git init; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Run commands from the correct project folder. Edit a heading, inspect the diff and commit again. Check git log. Do not run destructive history or reset commands on someone else's repository.

Question: What does git add do?
Answer: Stages selected changes for a future commit.

Try it yourself
Create three meaningful commits and explain what each records.

Quick knowledge check
Question: What does git commit record?
Answer: A snapshot of staged changes

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://docs.github.com/en/get-started/using-git/about-git
https://docs.github.com/en/get-started

### 47. GitHub, branches and collaboration
Learning outcome
GitHub hosts Git repositories. Remote branches, push, pull and pull requests support collaboration. A branch isolates changes. Resolve conflicts by understanding both changes; never commit credentials.

Step 1: Instructor explanation and demonstration
Create a practice branch, change a heading, merge or open a pull request, and inspect history.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
A branch points to a line of commits and lets you isolate changes. A remote is a repository location; push uploads commits, pull retrieves and integrates changes according to configuration. Pull requests describe the intent, changes, testing and known limitations so collaborators can review. When a conflict occurs, inspect both sides and resolve deliberately; never blindly choose all incoming code. Use authorized repositories, authentication mechanisms and secret-free commits. If a secret is committed, revoke/rotate it and follow repository cleanup guidance rather than merely deleting the file.

Example (copy into the indicated file or tool)
```
git switch -c feature/contact-form
git add contact.html
git commit -m "Add labeled contact form"
git push -u origin feature/contact-form
# Open a pull request in your practice GitHub repository.
```

Illustrated example: GitHub, branches and collaboration — Example / starting point: git switch -c feature/contact-form; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Create a practice repository on GitHub, connect origin as documented and push a feature branch. Write a PR summary with one tested user flow. Compare branch history and merge only in the practice repository.

Question: What is a pull request for?
Answer: Proposing and reviewing changes before integrating them.

Try it yourself
Push an authorized repository with README, .gitignore and feature branch.

Quick knowledge check
Question: Why create a feature branch?
Answer: To isolate work for review

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://docs.github.com/en/pull-requests/collaborating-with-pull-requests/proposing-changes-to-your-work-with-pull-requests/about-pull-requests
https://docs.github.com/en/get-started

### 48. Publish a static website
Learning outcome
A deployment serves a built or static site to users. Use a suitable static hosting service such as GitHub Pages; configure paths correctly. HTTPS protects transport. Inspect deployed links and mobile behavior; DNS and custom domains are optional.

Step 1: Instructor explanation and demonstration
Publish the HTML/CSS project through an available static host and test the public URL.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Hosting serves resources at an address. Static HTML/CSS/JS projects need no backend unless features require server processing. GitHub Pages can serve from a configured branch or workflow; use the documented settings for the repository. A project site may use a subpath, so absolute paths starting with / can break. For a custom domain, DNS and HTTPS configuration are separate from code. Cache can delay visible changes. Do not publish private or licensed material without authorization.

Example (copy into the indicated file or tool)
```
Static release checklist
1. Commit index.html and assets.
2. Configure an authorized static host (e.g. GitHub Pages) using its documented workflow.
3. Open the published HTTPS URL.
4. Test navigation, images, mobile layout and form limitations.
5. Document repository and live link in README.
```

Illustrated example: Publish a static website — Example / starting point: Static release checklist; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Deploy the practice site and open it in a private browser window. Inspect Network for 404 responses and fix paths. If no host account is available, demonstrate a local server and record that deployment remains incomplete.

Question: Why test the deployed URL rather than just local files?
Answer: Hosting paths, caching and build configuration can differ from local conditions.

Try it yourself
Submit a deployed URL, repository and README explaining local setup.

Quick knowledge check
Question: What verifies a successful deployment?
Answer: Opening and testing the deployed site

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://docs.github.com/en/pages/getting-started-with-github-pages/creating-a-github-pages-site
https://docs.github.com/en/get-started

## 12 · Modern JavaScript development tools (1 week)

### 49. Node.js, npm and package management
Learning outcome
Node.js executes JavaScript outside the browser. npm installs dependencies and runs scripts; package.json describes a project, and a lockfile records dependency resolution. Use a supported Node version and review package trust.

Step 1: Instructor explanation and demonstration
Install or open Node, verify node and npm versions, initialize a practice project and run an npm script.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Node.js executes JavaScript outside the browser; it has different APIs, so document and window are not normally available. npm manages packages and scripts. package.json describes dependencies, scripts and metadata; package-lock.json records resolved versions. dependencies are needed by application/runtime builds, devDependencies typically support development tools; a project's build environment must install required build tools. Use a currently supported Node release compatible with the project's tooling. Review package provenance and installation scripts; avoid running unknown commands.

Example (copy into the indicated file or tool)
```
node --version
npm --version
npm init -y
# package.json example: {"scripts":{"hello":"node hello.js"}}
# hello.js: console.log('Node works');
npm run hello
```

Illustrated example: Node.js, npm and package management — Example / starting point: node --version; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Create hello.js and add a hello script without replacing other package fields. Verify output. Compare a browser-only DOM expression with a Node console command. Do not commit node_modules or .env.

Question: What is package-lock.json for?
Answer: Recording resolved dependency versions for reproducible installation.

Try it yourself
Explain dependencies versus devDependencies and create a working package script.

Quick knowledge check
Question: Which file normally declares npm scripts?
Answer: package.json

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://docs.npmjs.com/cli/using-npm/scripts
https://vite.dev/guide/

### 50. Vite, development server and builds
Learning outcome
Vite provides a development server and production build. Development convenience differs from optimized output. Environment variables exposed to browser code are public. Use the official setup instructions for the installed version.

Step 1: Instructor explanation and demonstration
Create a vanilla Vite project, run npm install, npm run dev and npm run build; inspect the output directory.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Vite provides a development server, module handling and a production build. Use official setup requirements and a compatible Node release. npm run dev starts a server and prints a local URL; keep the terminal running. Build produces a static output directory, usually dist; npm run preview previews that production build locally, not a production hosting service. import statements make module dependencies clear. Variables exposed to client bundles are public; VITE_ variables must not contain secrets. Configure base paths for subpath hosting when necessary.

Example (copy into the indicated file or tool)
```
npm create vite@latest frontend-lab -- --template vanilla
cd frontend-lab
npm install
npm run dev
npm run build
npm run preview
```

Illustrated example: Vite, development server and builds — Example / starting point: npm create vite@latest frontend-lab -- --template vanilla; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Follow each command in your own practice folder. Edit main.js and observe reload. Build and preview, inspect dist, and compare the console/network output. If Node version is unsupported, follow the official requirements rather than guessing.

Question: What should a static host receive for a typical Vite production site?
Answer: The built output (usually dist), with correct path configuration.

Try it yourself
Move a small JS project into Vite and demonstrate its production build.

Quick knowledge check
Question: Which output is deployed to static hosting?
Answer: The production build output

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://vite.dev/guide/
https://vite.dev/guide/

### 51. Code quality and project organization
Learning outcome
Separate components, utilities, assets and styles. Format consistently, lint when useful and keep dependencies minimal. A README explains installation and scripts. Review AI-generated code before using it.

Step 1: Instructor explanation and demonstration
Refactor a messy small app into modules, run lint if configured, and document commands.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Organize code by responsibility: UI components, utilities, styles, assets and entry point. Use a consistent formatter and linter; formatting is not a substitute for understanding. README should explain purpose, prerequisites, setup commands, tests and limitations. CSS tooling includes preprocessors, PostCSS, CSS modules and utility frameworks; learn native CSS first, then compare how tools solve actual problems. Treat dependencies and AI-assisted code as code you must review, test and be able to explain. Use a lockfile and avoid unnecessary dependencies.

Example (copy into the indicated file or tool)
```
src/
  main.js
  components/
  utils/calculate.js
  styles/main.css
  assets/
README.md
// utils/calculate.js
export const total = (price,qty) => price * qty;
```

Illustrated example: Code quality and project organization — Example / starting point: src/; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Refactor calculation logic into a module and import it from main.js. Run build and any configured lint/test scripts. Compare a native CSS component with a utility-class approach using documentation; no framework is required for the foundation project.

Question: Why separate a calculation utility from UI code?
Answer: It can be reused and tested independently.

Try it yourself
Submit a clean Vite project with a reproducible build and README.

Quick knowledge check
Question: Why keep a lockfile?
Answer: To support reproducible dependency installation

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/curriculum/extensions/css-tooling/
https://vite.dev/guide/

## 13 · TypeScript fundamentals (1 week)

### 52. Types, inference and function signatures
Learning outcome
TypeScript checks types during development and compiles to JavaScript. Use string, number, boolean and inferred types. Annotate function parameters and return values when useful. Types do not validate real external data at runtime.

Step 1: Instructor explanation and demonstration
Create a typed function, provoke a type error and correct it. Compare inferred and annotated types.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
TypeScript adds static type checking to JavaScript. Annotations describe expected values, and inference can determine many types without explicit annotation. A function signature specifies parameters and return type; TypeScript catches incompatible calls before execution. It does not replace runtime validation, and transpilation erases types. Use a Vite vanilla-ts project or the TypeScript playground; run tsc --noEmit where configured because bundling may not perform full type checking.

Example (copy into the indicated file or tool)
```
function total(price: number, quantity: number): number {
  return price * quantity;
}
const result = total(20, 3);
let title: string = 'Web course';
const ready: boolean = true;
// total('20', 3) should fail type checking.
```

Illustrated example: Types, inference and function signatures — Example / starting point: function total(price: number, quantity: number): number {; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Run the example in TypeScript Playground, then uncomment the invalid call and read the diagnostic. Correct the call by explicitly validating/converting input. Use number rather than Number as a primitive annotation.

Question: Will a TypeScript annotation validate an API response automatically?
Answer: No; runtime checks remain necessary.

Try it yourself
Write typed price and formatting functions.

Quick knowledge check
Question: What happens to TypeScript types at runtime?
Answer: They are generally erased during compilation

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://www.typescriptlang.org/docs/handbook/2/everyday-types.html
https://www.typescriptlang.org/docs/handbook/intro.html

### 53. Interfaces, unions and narrowing
Learning outcome
Interfaces and type aliases describe shapes. Union types represent alternatives; narrowing checks which alternative applies. Optional properties may be absent. Avoid any when a safe type is available.

Step 1: Instructor explanation and demonstration
Model Product and a loading/success/error union. Narrow a value with a discriminator.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
An interface describes object shape; a type alias can name unions and other types. Optional fields may be absent, so guard access. A union describes allowed alternatives. A discriminated union has a common field, here status; checking it narrows which fields are available. This makes loading and error states explicit and prevents code from reading items from an error result. Use unknown for unverified external data and refine it instead of defaulting to any.

Example (copy into the indicated file or tool)
```
interface Product { id: number; name: string; price: number; description?: string; }
type Result = { status:'loading' } | { status:'success'; items:Product[] } | { status:'error'; message:string };
function display(result:Result):string { if(result.status==='success') return result.items.map(p=>p.name).join(', '); if(result.status==='error') return result.message; return 'Loading'; }
```

Illustrated example: Interfaces, unions and narrowing — Example / starting point: interface Product { id: number; name: string; price: number; description?: string; }; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Create a Product and three Result values; pass them to display. Try reading result.items before narrowing and observe the type error. Add an empty-success state handling without casting everything to any.

Question: Why use a discriminated union?
Answer: It models mutually exclusive states and supports safe narrowing.

Try it yourself
Type an array of products and an API-result union.

Quick knowledge check
Question: What does a union type represent?
Answer: One of several possible types

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://www.typescriptlang.org/docs/handbook/2/narrowing.html
https://www.typescriptlang.org/docs/handbook/intro.html

### 54. Typed modules and practical migration
Learning outcome
Use TypeScript modules and compiler settings. Convert incrementally, keep strict checks, and validate external JSON before assuming its shape. Generic functions describe reusable relationships.

Step 1: Instructor explanation and demonstration
Convert one Vite utility to TypeScript and handle unknown JSON with a runtime check.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
A type guard inspects runtime data and narrows unknown to a safer type. The is Product return annotation tells the checker what a successful guard proves, so implement it honestly. Generics describe reusable relationships: first<T> returns an element of the same type or undefined. Modules export typed functions and import them in other files. Enable strict checks and handle optional values. A type assertion (as Product) does not validate JSON; use guards or a schema validator.

Example (copy into the indicated file or tool)
```
type Product = { id:number; name:string };
function isProduct(value:unknown): value is Product { return typeof value==='object' && value!==null && 'id' in value && typeof value.id==='number' && 'name' in value && typeof value.name==='string'; }
function first<T>(items:T[]):T|undefined { return items[0]; }
const raw:unknown = JSON.parse('{"id":1,"name":"Book"}');
if(isProduct(raw)) console.log(raw.name);
```

Illustrated example: Typed modules and practical migration — Example / starting point: type Product = { id:number; name:string };; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Try raw values missing name or having a string ID; the guard should reject. Migrate one utility and its tests to .ts, run type checking and build. Test an empty array with first<number>([]).

Question: What is unknown useful for?
Answer: Representing data that must be checked before using it as a specific type.

Try it yourself
Migrate a small task list or calculator to typed modules and build it.

Quick knowledge check
Question: Why validate external JSON even with TypeScript?
Answer: Runtime data can differ from declared types

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://www.typescriptlang.org/docs/handbook/2/generics.html
https://www.typescriptlang.org/docs/handbook/intro.html

## 14 · React fundamentals (2 weeks)

### 55. Components and JSX
Learning outcome
React builds interfaces from reusable components. JSX describes UI with JavaScript expressions and HTML-like syntax. Component names begin with uppercase letters. Keep rendering predictable and use semantic elements.

Step 1: Instructor explanation and demonstration
Create a React project with Vite and make Header and ServiceCard components.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
React describes UI as a tree of components. A function component returns JSX; JSX combines markup-like syntax and expressions in braces. Component names begin uppercase; native HTML tags are lowercase. Return one enclosing element or fragment, close tags, and use className for CSS classes. Props, state and events are introduced next. Use a supported React template with Vite or the official learning environment; do not paste JSX into a plain script tag without a suitable build process.

Example (copy into the indicated file or tool)
```
// In a React/Vite project, App.jsx
function Header(){ return <header><h1>Service catalogue</h1></header>; }
function ServiceCard(){ return <article><h2>Website design</h2><p>Responsive websites.</p></article>; }
export default function App(){ return <main><Header/><ServiceCard/></main>; }
```

Illustrated example: Components and JSX — Example / starting point: // In a React/Vite project, App.jsx; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Create a React project using the official Vite React template, replace App.jsx, and confirm the heading and card render. Extract another component. Inspect the resulting HTML and compare it with the original JSX.

Question: Why start component names with uppercase letters?
Answer: React distinguishes custom components from built-in HTML tags.

Try it yourself
Build a page from at least three components.

Quick knowledge check
Question: What is a React component?
Answer: A reusable unit of UI

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://react.dev/learn/your-first-component
https://react.dev/learn

### 56. Props and composition
Learning outcome
Props pass data from a parent to a child; treat them as read-only. Children enable composition. Keep components focused and reuse them rather than duplicating markup.

Step 1: Instructor explanation and demonstration
Pass title, price and description to a card and render multiple cards.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Props are inputs supplied by a parent. Destructuring makes named props clear. Treat props as read-only; a child should not mutate the parent's data. children contains nested JSX, enabling composition. Pass strings in quotes and JavaScript expressions in braces; a function can be passed as an event callback. Design small components around real reuse, not every single element. Use meaningful native controls and consistent props.

Example (copy into the indicated file or tool)
```
function ServiceCard({ title, description, children }) { return <article className="card"><h2>{title}</h2><p>{description}</p>{children}</article>; }
export default function App(){return <ServiceCard title="Design" description="Mobile-friendly websites"><a href="/contact">Request a quote</a></ServiceCard>;}
```

Illustrated example: Props and composition — Example / starting point: function ServiceCard({ title, description, children }) { return <article className…; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Render a second ServiceCard with different values and compare the shared structure. Add a price prop and a fallback for missing text. Explain why editing a prop inside the child is not a reliable update mechanism.

Question: What is children in React?
Answer: The content nested inside a component when it is used.

Try it yourself
Create reusable Button and ProductCard components with props.

Quick knowledge check
Question: How does a parent usually pass data to a child?
Answer: Props

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://react.dev/learn/passing-props-to-a-component
https://react.dev/learn

### 57. State and events
Learning outcome
useState stores component state; updating state schedules rendering. Use event handlers to respond to users. Do not mutate arrays or objects in state directly; use functional updates when derived from previous state.

Step 1: Instructor explanation and demonstration
Build a counter and toggle; add an item immutably to state.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
State is a component's memory between renders. useState returns the current value and an updater; a state update requests a new render. A functional updater receives the previous state and is useful when the next value depends on it. Do not assign directly to qty. Treat arrays/objects as immutable and create updated values. Event handlers are functions passed to onClick; do not call setQty during rendering. Hooks must be called at the top level of function components or custom hooks, not inside conditional branches.

Example (copy into the indicated file or tool)
```
import { useState } from 'react';
export default function Quantity(){
 const [qty,setQty]=useState(1);
 return <div><button type="button" disabled={qty<=1} onClick={()=>setQty(q=>Math.max(1,q-1))}>Decrease</button><output aria-live="polite">{qty}</output><button type="button" disabled={qty>=10} onClick={()=>setQty(q=>Math.min(10,q+1))}>Increase</button></div>;
}
```

Illustrated example: State and events — Example / starting point: import { useState } from 'react';; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Test the minimum 1 and maximum 10, rapid clicks and keyboard activation. Add a calculated subtotal derived from qty rather than separate redundant state. Explain which value changes and why React rerenders.

Question: Why use setQty(q => q + 1) when based on prior state?
Answer: It uses the latest queued previous value rather than a potentially stale render value.

Try it yourself
Create an interactive quantity selector with valid limits.

Quick knowledge check
Question: Which hook stores local component state?
Answer: useState

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://react.dev/learn/state-a-components-memory
https://react.dev/learn

### 58. Lists, keys and conditional rendering
Learning outcome
Map arrays to components and assign stable keys from data identifiers. Conditional rendering displays suitable UI for loading, empty or other states. Avoid array indexes as keys for changing lists.

Step 1: Instructor explanation and demonstration
Render a filtered product list with stable IDs and an empty message.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Rendering lists commonly uses map; filter computes visible items before rendering. key identifies siblings across updates, allowing React to match previous and next elements. Use stable IDs from data, not random keys or array positions for mutable lists. Conditional rendering can use if, ternary or && with care: zero can appear as text when used with &&. Loading, empty, error and success are distinct UI states; design them deliberately.

Example (copy into the indicated file or tool)
```
const products=[{id:1,name:'Design'},{id:2,name:'Hosting'}];
export default function ProductList({query=''}){
 const visible=products.filter(p=>p.name.toLowerCase().includes(query.toLowerCase()));
 return visible.length===0 ? <p>No services found.</p> : <ul>{visible.map(p=><li key={p.id}>{p.name}</li>)}</ul>;
}
```

[[visual|Lists, keys and conditional rendering|Example / starting point|const products=[{id:1,name:'Design'},{id:2,name:'Hosting'}];|Verification|Run, inspect and explain the result]]

Step 4: Test, debug and improve
Pass query='host', then a nonmatching query. Add a product and reorder data; confirm keys remain stable. Build a reusable EmptyState component and compare against an empty blank page.

Question: Why avoid random keys?
Answer: They change every render and can cause unnecessary remounts or lost component state.

Try it yourself
Build filterable cards and explain how keys help reconciliation.

Quick knowledge check
Question: What makes a useful list key?
Answer: A stable unique item identifier

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://react.dev/learn/rendering-lists
https://react.dev/learn

### 59. React forms and validation
Learning outcome
Controlled inputs derive their value from state and update through onChange. Submit handlers validate and process values. Use labels and accessible errors. Avoid storing derived values unnecessarily.

Step 1: Instructor explanation and demonstration
Build a controlled contact form with inline validation and no real message sending.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
A controlled input receives its value from state and updates through onChange. htmlFor associates labels in JSX. onSubmit handles keyboard and button submissions. HTML email validation is useful; real servers must validate and authorize independently. Keep error or status text visible, associate field-specific errors with controls, and disable submission only when there is a clear reason. React can also use uncontrolled inputs with form data; learn controlled inputs first to understand state. The example is a demo and does not send email.

Example (copy into the indicated file or tool)
```
import {useState} from 'react';
export default function Contact(){ const [email,setEmail]=useState('');const [message,setMessage]=useState('');function submit(e){e.preventDefault();setMessage(email.trim()?'Practice submission recorded locally.':'Enter an email.');}return <form onSubmit={submit}><label htmlFor="email">Email</label><input id="email" type="email" value={email} onChange={e=>setEmail(e.target.value)} required/><button type="submit">Send</button><p role="status">{message}</p></form>; }
```

Illustrated example: React forms and validation — Example / starting point: import {useState} from 'react';; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Enter valid and invalid addresses; verify no real network request occurs. Add a required message field and an error summary or inline error association. Keep the form usable with keyboard and do not clear values after a failed request.

Question: What keeps a controlled input in sync?
Answer: Its value prop and onChange handler update React state.

Try it yourself
Create a React form with name, email and clear error messages.

Quick knowledge check
Question: What controls a controlled input's displayed value?
Answer: React state

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://react.dev/learn/reacting-to-input-with-state
https://react.dev/learn

### 60. Effects and lifecycle thinking
Learning outcome
useEffect synchronizes with external systems after rendering. Dependencies determine when it reruns; cleanup removes subscriptions or cancels stale work. Avoid using effects for simple derived calculations.

Step 1: Instructor explanation and demonstration
Create an effect for document title and a request with cleanup; compare with derived filtered data.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
An effect synchronizes React with an external system such as a network request, event listener or document title. Dependencies describe reactive values used by the effect. Cleanup runs before resynchronization and unmounting; abort a request or remove listeners when appropriate. Development Strict Mode may run setup/cleanup an extra time to expose mistakes. Do not use an effect for ordinary calculations derived from props/state. This example assumes a Vite root-hosted public/data.json with valid unique IDs; add loading/empty states and validate fields for a real project.

Example (copy into the indicated file or tool)
```
import {useEffect,useState} from 'react';
export default function Services(){const [data,setData]=useState([]);const [error,setError]=useState('');useEffect(()=>{const controller=new AbortController();fetch('/data.json',{signal:controller.signal}).then(r=>{if(!r.ok)throw new Error('Request failed');return r.json();}).then(items=>setData(Array.isArray(items)?items:[])).catch(e=>{if(e.name!=='AbortError')setError(e.message);});return()=>controller.abort();},[]);return error?<p>{error}</p>:<ul>{data.map(x=><li key={x.id}>{x.name}</li>)}</ul>;}
```

Illustrated example: Effects and lifecycle thinking — Example / starting point: import {useEffect,useState} from 'react';; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Place sample JSON in public/data.json, run the app, and test a missing file. Add a loading state. Compare derived filtered data computed during rendering with an unnecessary effect that sets filtered state. For subpath hosting, use the configured base URL.

Question: What should an effect cleanup do for a pending fetch?
Answer: Cancel or otherwise prevent stale work from affecting the component.

Try it yourself
Build a small component that loads mock data and handles errors without stale updates.

Quick knowledge check
Question: What is a good use of an effect?
Answer: Synchronizing with an external system

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://react.dev/learn/synchronizing-with-effects
https://react.dev/learn

## 15 · React application development (1 week)

### 61. Routing and application structure
Learning outcome
Client-side routing maps URLs to views and supports navigation without full reloads. Use an appropriate routing library and documented APIs. Handle not-found pages and refresh/deep links on the deployed host.

Step 1: Instructor explanation and demonstration
Build home, products and detail routes with navigation and a not-found view.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Client-side routing maps locations to UI components. A router Link changes application location while maintaining browser history; a normal external link still uses an anchor. Routes can include path parameters and nested layouts. A not-found route helps users recover. Static hosting must be configured for direct visits to client routes or use a documented hash-based strategy when appropriate. React Router APIs vary by major version; use a compatible current package and its official examples. Routing does not enforce backend access control.

Example (copy into the indicated file or tool)
```
// Example using react-router-dom; install documented compatible package.
import {BrowserRouter,Routes,Route,Link} from 'react-router-dom';
function Home(){return <h1>Home</h1>;}function Services(){return <h1>Services</h1>;}function Missing(){return <h1>Page not found</h1>;}
export default function App(){return <BrowserRouter><nav><Link to="/">Home</Link> <Link to="/services">Services</Link></nav><main><Routes><Route path="/" element={<Home/>}/><Route path="/services" element={<Services/>}/><Route path="*" element={<Missing/>}/></Routes></main></BrowserRouter>;}
```

Illustrated example: Routing and application structure — Example / starting point: // Example using react-router-dom; install documented compatible package.; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Install the compatible router package according to its docs. Test Home, Services, back/forward and a direct URL. Deploy on a host with SPA fallback or document the limitation. Add a detail route with an ID and validate a missing item.

Question: Why might refreshing /services return a server 404?
Answer: The server must serve the SPA entry point for client-managed routes.

Try it yourself
Create a multi-view React application and test direct navigation.

Quick knowledge check
Question: Why handle unknown routes?
Answer: To show a useful not-found page

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://reactrouter.com/
https://react.dev/learn

### 62. Shared state and API-driven UI
Learning outcome
Lift state to the nearest common parent when components share it. Context can distribute appropriate shared values; avoid excessive global state. Load data with clear status and validate API responses.

Step 1: Instructor explanation and demonstration
Build a shared cart or favorites state; fetch mock products and show loading/error states.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
When two siblings need the same data, lift state to their closest shared parent and pass values/callbacks through props. Keep one source of truth; derived totals should be calculated rather than duplicated. Context can distribute stable shared data through deeper trees, and useReducer can organize complex update rules. Start simple before introducing a state library. API data is external state with distinct loading/error/empty states; a data-fetching library may help caching later. Never store privileged secrets in state exposed to the browser.

Example (copy into the indicated file or tool)
```
import {useState} from 'react';
function Add({onAdd}){return <button onClick={onAdd}>Add service</button>;}
function Summary({count}){return <p>Selected: {count}</p>;}
export default function App(){const [count,setCount]=useState(0);return <><Add onAdd={()=>setCount(c=>c+1)}/><Summary count={count}/></>;}
```

Illustrated example: Shared state and API-driven UI — Example / starting point: import {useState} from 'react';; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Add a remove button and prevent negative counts. Extend the parent to store products and selected IDs; derive the summary. Load mock catalogue data and handle loading, error and retry. Explain when Context would be useful.

Question: Where should shared sibling state usually live?
Answer: In the nearest common parent that needs to coordinate them.

Try it yourself
Connect a list and summary through shared state and implement a retry action.

Quick knowledge check
Question: When is lifting state useful?
Answer: When sibling components need the same data

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://react.dev/learn/sharing-state-between-components
https://react.dev/learn

### 63. React application project
Learning outcome
Combine routing, reusable components, forms, state and API data into one coherent application. Test mobile layouts, empty states and errors. Avoid storing payment or credential secrets in the browser.

Step 1: Instructor explanation and demonstration
Review a fictional product catalog or service dashboard, implement a small feature and create a production build.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Build a coherent React application using routes, reusable components, props/state, form handling and a data source. Begin with a requirements checklist and mock JSON. Implement a working vertical slice (one complete user task) before adding features. Design loading, error, empty and success states. TypeScript may be used for models, but the learner should still explain JavaScript logic. Use semantic HTML and responsive CSS; test with keyboard and DevTools. No real payment, personal data or authentication claims in a mock project.

Example (copy into the indicated file or tool)
```
Project architecture
App → Router → Catalogue / Detail / Contact
Catalogue → FilterInput + ProductList + EmptyState
ProductList → ProductCard
Data → mock JSON + validated loading/error handling
Build: npm run build
README: setup, demo URL, features, limitations
```

Illustrated example: React application project — Example / starting point: Project architecture; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Build a service catalogue with search, detail, selected-services summary and a practice contact form. Use authorized data, deploy the build and record at least three acceptance tests. Ask the instructor to review a component and modify one prop live.

Question: What is a vertical slice?
Answer: A small complete user-facing feature from input through visible result.

Try it yourself
Deploy a functional React project with accessible navigation, search/filter, state and README.

Quick knowledge check
Question: What should be tested beyond the successful data response?
Answer: Loading, empty and error states

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://react.dev/learn/thinking-in-react
https://react.dev/learn

## 16 · Accessibility, SEO, testing and performance (1 week)

### 64. Accessibility and SEO fundamentals
Learning outcome
Use semantic HTML, labels, descriptive links, alternative text, focus order and sufficient contrast. SEO uses meaningful titles, useful content, crawlable links and metadata; indexing is not guaranteed. Accessible design benefits many users.

Step 1: Instructor explanation and demonstration
Audit a project using keyboard navigation and an accessibility checker; inspect title and headings.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Accessible structure, keyboard use and readable text help people complete tasks. Use WCAG-oriented checks, native controls, visible focus, meaningful names and alternative text; test with keyboard and, where possible, a screen reader. SEO helps crawlers understand useful pages through descriptive titles, headings, crawlable links and original content. A meta description may influence snippets but does not guarantee ranking. Provide correct canonical URL when needed, useful internal links and a sitemap for larger public sites. Keep private or draft areas protected by authorization, not just robots.txt. Progressive enhancement, semantic HTML and useful content benefit both usability and discoverability.

Example (copy into the indicated file or tool)
```
<a class="skip-link" href="#main">Skip to content</a>
<header><nav aria-label="Main"><a href="/">Home</a></nav></header>
<main id="main"><h1>Website design services</h1><img src="team.jpg" alt="Design team reviewing a layout" width="600" height="400"></main>
<!-- head -->
<title>Website design services | Example Studio</title>
<meta name="description" content="Responsive website design for small businesses.">
```

Illustrated example: Accessibility and SEO fundamentals — Example / starting point: <a class="skip-link" href="#main">Skip to content</a>; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Test keyboard-only use from the first Tab key, inspect landmarks and run an accessibility audit. Improve titles and descriptions on two pages. Validate HTML and test a real mobile device. Avoid keyword stuffing and fabricated structured data.

Question: Can robots.txt protect confidential pages?
Answer: No; it is crawl guidance, not access control.

Try it yourself
Fix three accessibility issues and add meaningful title/description metadata.

Quick knowledge check
Question: What should a decorative image usually use?
Answer: Empty alt text

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://www.w3.org/WAI/tutorials/page-structure/
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 65. Testing, debugging and front-end security
Learning outcome
Test pure functions, components and user flows. Include normal, edge and error cases; manually verify on browsers and devices. Treat external input as untrusted; avoid unsafe HTML, leaked secrets and unauthorized data.

Step 1: Instructor explanation and demonstration
Write simple assertions or use a test runner; inspect Console and Network. Demonstrate safe text rendering.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Unit tests check focused logic, integration tests check collaborating pieces and end-to-end tests simulate a user flow. Use normal, boundary and error cases, readable names and deterministic data. In browsers, inspect Console and Network and reproduce defects. Learn a component test tool and browser automation such as Playwright using documented setup; tests complement manual review. Treat input as untrusted: render text safely, validate on the server, use HTTPS and authorization, never expose privileged API credentials. Be careful with browser storage and avoid unnecessary collection of personal information. A client-side check cannot protect a backend route.

Example (copy into the indicated file or tool)
```
// calc.js
export function total(price, qty){ if(!Number.isFinite(price)||!Number.isInteger(qty)||price<0||qty<0) throw new Error('Invalid input');return price*qty; }
// Example test using Node's built-in runner (ES module project)
import {test} from 'node:test';
import assert from 'node:assert/strict';
import {total} from './calc.js';
test('calculates total',()=>assert.equal(total(25,3),75));
test('rejects invalid quantity',()=>assert.throws(()=>total(25,-1)));
```

Illustrated example: Testing, debugging and front-end security — Example / starting point: // calc.js; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Save the test in a separate test file in an ES module project and run node --test. Add a zero quantity case, then deliberately break calculation to see failure. Write manual test steps for a form. Demonstrate using textContent for untrusted strings rather than innerHTML.

Question: What is the difference between a unit test and end-to-end test?
Answer: A unit test checks small logic; an end-to-end test checks a complete user flow.

Try it yourself
Add tests for calculations, form validation and one main UI interaction.

Quick knowledge check
Question: What is a good security default for displaying untrusted text?
Answer: Render as text rather than raw HTML

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/curriculum/extensions/testing/
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 66. Performance and final release checks
Learning outcome
Measure before optimizing. Reduce large assets, reserve image dimensions, lazy-load noncritical images and avoid needless dependencies. Inspect network and performance tools; build and test actual output.

Step 1: Instructor explanation and demonstration
Run a browser audit, inspect large requests, compress an image and compare before/after.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Performance should be measured, not guessed. Largest Contentful Paint concerns major visible content, Interaction to Next Paint reflects interaction responsiveness, and Cumulative Layout Shift measures unexpected visual movement. Reduce oversized assets, reserve image dimensions, lazy-load noncritical content, avoid unnecessary JS and use caching appropriately. Do not lazy-load the main hero blindly. Use responsive images, font fallbacks and code splitting only when useful. Test mobile connections and real user flows; Lighthouse lab results are diagnostic, not guarantees of real-world experience.

Example (copy into the indicated file or tool)
```
<img src="hero.webp" alt="Studio workspace" width="1200" height="675" fetchpriority="high">
<img src="gallery.webp" alt="Sample design" width="600" height="400" loading="lazy">
// Before optimizing: DevTools → Network / Performance → record and compare.
```

Illustrated example: Performance and final release checks — Example / starting point: <img src="hero.webp" alt="Studio workspace" width="1200" height="675" fetchpriorit…; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Measure a practice page before and after compressing an image, keeping dimensions unchanged. Record file size, timing and visual difference. Check keyboard interaction, links, errors, production build and deployment after optimization.

Question: Why measure before optimizing?
Answer: It identifies the actual bottleneck and provides a baseline for comparison.

Try it yourself
Create a release checklist covering performance, accessibility, links, errors and deployment.

Quick knowledge check
Question: What should guide optimization?
Answer: Measured bottlenecks

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://web.dev/learn/performance
https://developer.mozilla.org/en-US/docs/Learn_web_development/

## 17 · Professional portfolio and final capstone project (2 weeks)

### 67. Portfolio strategy and professional presentation
Learning outcome
A portfolio demonstrates actual work and reasoning. Include clear project summaries, live links, repositories, responsibilities and limitations. Do not claim features you did not build.

Step 1: Instructor explanation and demonstration
Review a fictional portfolio and draft case studies for the static and React projects.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
A portfolio is evidence of skill, not just an attractive page. A concise case study describes a real problem, your role, constraints, implementation, verification and outcome. Link code and deployed demos; avoid sharing private client data, unlicensed assets or claims you cannot prove. Include a README and contact method. Practice explaining tradeoffs, receiving review comments and estimating work. A recruiter should understand what you personally built and how you tested it.

Example (copy into the indicated file or tool)
```
Case study template
Project: responsive service website
Problem: visitors need clear service information on phones
My work: semantic HTML, responsive CSS, navigation and form UI
Verification: 320/768/1280px tests, keyboard review, valid links
Evidence: repository + live URL + authorized screenshots
Limitations: contact form is a demo
```

Illustrated example: Portfolio strategy and professional presentation — Example / starting point: Case study template; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Create two case studies for the foundation and React projects. Verify public links and remove secrets. Ask a partner to read the portfolio and explain your role back to you. Correct unclear statements.

Question: What makes a case study credible?
Answer: Verifiable work, honest responsibilities and evidence of testing.

Try it yourself
Write two honest project case studies and sketch a portfolio page.

Quick knowledge check
Question: What makes a portfolio credible?
Answer: Verifiable projects and clear responsibilities

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/curriculum/getting-started/soft-skills/
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 68. Capstone brief and architecture
Learning outcome
Choose a realistic front-end project such as a service booking UI, product catalog or learning dashboard. Define user stories, data model, routes, components and acceptance criteria. Use mock services for unavailable backends.

Step 1: Instructor explanation and demonstration
Create a capstone plan and break it into a small prioritized backlog.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Requirements turn a broad idea into testable work. User stories describe a user goal; acceptance criteria define observable success. A route map, component sketch and data model establish architecture. Keep a prioritized backlog and scope the project to available time. Choose mock data or an authorized API and document unsupported server features. Plan accessible controls and error states from the beginning. Avoid collecting real sensitive details for a practice dashboard.

Example (copy into the indicated file or tool)
```
Capstone example: service-request dashboard (fictional data)
User story: As a visitor, I can filter services so I can find one that meets my need.
Acceptance: query filters visible cards; no matches shows a message; clear restores all cards; keyboard works.
Routes: /, /services, /services/:id, /contact
Data model: {id,name,description,priceMinor}
Backlog: layout → filtering → detail → form → testing → deployment.
```

Illustrated example: Capstone brief and architecture — Example / starting point: Capstone example: service-request dashboard (fictional data); Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Choose one capstone with instructor approval. Write five user stories and acceptance criteria, draw wireframes and create a repository. Identify the minimum complete flow before adding optional features.

Question: What makes an acceptance criterion useful?
Answer: It states behavior that can be demonstrated and checked.

Try it yourself
Submit wireframes, requirements, data model and implementation milestones.

Quick knowledge check
Question: What defines completion of a user story?
Answer: Testable acceptance criteria

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://react.dev/learn/thinking-in-react
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 69. Capstone implementation: structure and design
Learning outcome
Build the layout and component structure first. Use semantic markup, responsive CSS and consistent visual tokens. Establish routing and sample data before complex interactions.

Step 1: Instructor explanation and demonstration
Implement the main screens, navigation and responsive component system.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Implement core screens with semantic landmarks, clear headings, accessible links/buttons and shared design tokens. Split reusable UI from page-specific layout. Use mobile-first CSS and let content determine breakpoints. Create route placeholders and sample data, then build each main screen. Keep state minimal until behavior is introduced; design empty and loading placeholders now. Use permitted assets and consistent naming. Commit meaningful changes as you complete each slice.

Example (copy into the indicated file or tool)
```
src/components/Header.jsx
src/components/ServiceCard.jsx
src/pages/Catalogue.jsx
src/pages/Detail.jsx
src/styles/tokens.css
:root { --space: 1rem; --brand: #a84208; }
.catalogue { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr)); gap:var(--space); }
```

Illustrated example: Capstone implementation: structure and design — Example / starting point: src/components/Header.jsx; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Implement header, catalogue, detail and contact layout. Check 320px, 768px and 1280px and long service names. Demonstrate reusable card props with two different products. Record defects and commit the corrected layout.

Question: Why start with sample data before live integration?
Answer: It lets you establish structure, states and behavior without depending on external services.

Try it yourself
Complete the visual structure and test narrow, medium and wide screens.

Quick knowledge check
Question: Why build reusable components?
Answer: Consistency and maintainability

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://web.dev/learn/design
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 70. Capstone implementation: behavior and data
Learning outcome
Add validated forms, filtering, state management and API or mock data integration. Provide loading, empty and error feedback. Do not simulate successful real payments or sensitive submissions as if they were live.

Step 1: Instructor explanation and demonstration
Implement the highest-priority user flow and demonstrate failure handling.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Add interaction incrementally: filtering, selection, detail and a form. Keep IDs stable, update state immutably, derive results from data, and handle missing records. Validate external data and implement loading, error, retry and empty states. Use functional state updates when based on previous values. If an API request can become stale, cancel it or ignore obsolete responses. A mock checkout or form must be clearly labeled and must not collect real card data or claim a transaction occurred. Follow accessibility patterns for dynamic status announcements.

Example (copy into the indicated file or tool)
```
// Example state update pattern
const addSelection = id => setSelected(previous => previous.includes(id) ? previous : [...previous,id]);
const removeSelection = id => setSelected(previous => previous.filter(value => value !== id));
const visible = services.filter(service => service.name.toLowerCase().includes(query.toLowerCase()));
// Submit demo form: validate, show pending/error/success, label mock behavior.
```

Illustrated example: Capstone implementation: behavior and data — Example / starting point: // Example state update pattern; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Connect the main flow and test add/remove/repeated clicks, empty results, missing detail and failed network. Add at least one unit test for logic. Ask the instructor to review state ownership and show a small live modification.

Question: Why prevent duplicate selected IDs?
Answer: It keeps application state consistent and avoids misleading counts.

Try it yourself
Complete core interactions and document which integrations are mocked.

Quick knowledge check
Question: How should unavailable backend behavior be represented?
Answer: Clearly labeled mock or limitation

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://react.dev/learn/choosing-the-state-structure
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 71. Capstone quality review and deployment
Learning outcome
Test functionality, accessibility, mobile design, performance and code quality. Record defects and fix high-priority ones. Build and deploy from a clean repository; verify the deployed URL and instructions.

Step 1: Instructor explanation and demonstration
Perform a structured review, run production build and test the hosted site.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Review against each acceptance criterion and categorize defects by impact. Verify the production build, not only the development server. Inspect accessible names, contrast, keyboard focus, responsive layout and errors. Test the deployed URL with a fresh session; ensure route fallback and asset paths work. Use an appropriate static host and do not publish secrets. Record test evidence and known limitations. If automated tests are configured, run them and report failures honestly; a successful build alone is not functional verification.

Example (copy into the indicated file or tool)
```
Final release checklist
npm run build
npm run preview
npm test (if configured)
Type-check (if TypeScript configured)
Keyboard navigation + focus
Mobile and desktop viewport checks
Network/Console errors
Public URL + direct route + reload
README + known limitations
```

Illustrated example: Capstone quality review and deployment — Example / starting point: Final release checklist; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Complete a release matrix with test, expected, actual and pass/fail. Fix high-priority defects, commit, deploy and repeat the main flow. Ask a second person to test one task without instructions.

Question: Why test the production build?
Answer: Build-time paths, optimization and deployment configuration can differ from development.

Try it yourself
Submit a live demo, source repository, test results and known limitations.

Quick knowledge check
Question: What should be verified after deployment?
Answer: Real hosted user flows and links

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://web.dev/learn/performance
https://developer.mozilla.org/en-US/docs/Learn_web_development/

### 72. Final demonstration and next steps
Learning outcome
Explain the problem, architecture, key implementation choices, tests and tradeoffs. Demonstrate the application live and answer questions. Identify improvements and a learning plan; certification follows Academy policy.

Step 1: Instructor explanation and demonstration
Present the capstone, review rubric and ask the learner to explain a component, CSS layout and JS event.

Step 2: Guided practice
Repeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.

Step 3: Detailed explanation and worked example
Professional competence includes explaining code, modifying it and understanding limitations. During the demonstration, describe why semantic HTML, layout choices, JavaScript state and components fit the requirement. Show a failing edge case and how the UI handles it. Explain how you reviewed dependencies or AI-assisted code, and which work is yours. The instructor should assess evidence and understanding, not just visual polish. Certification follows iWorks Academy's existing completion and approval rules; this course is aligned with recognized resources but not externally accredited by them.

Example (copy into the indicated file or tool)
```
Final presentation outline
1. Problem and user goal
2. Design and architecture
3. Live main user flow
4. One component and its state
5. Responsive/accessibility evidence
6. Tests, limitations and next improvements
7. Repository + deployed URL
```

Illustrated example: Final demonstration and next steps — Example / starting point: Final presentation outline; Verification: Run, inspect and explain the result.

Step 4: Test, debug and improve
Present for 10–15 minutes, answer questions, and make one small code change live. Submit the repository, deployed link, README and reflection. Agree on a next learning goal such as deeper testing, CSS tooling, PWAs or backend fundamentals.

Question: What is a stronger signal of understanding than copying a polished template?
Answer: Explaining, testing and modifying your own implementation.

Try it yourself
Submit portfolio, capstone source/live URL and reflection; complete final instructor review.

Quick knowledge check
Question: What demonstrates understanding most directly?
Answer: Explaining and modifying your own working code

Completion checkpoint
Complete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.

Further reading
https://developer.mozilla.org/en-US/curriculum/resources-for-educators/
https://developer.mozilla.org/en-US/docs/Learn_web_development/

## Assessed projects
Submit the responsive multi-page website and JavaScript task manager. Include source files, screenshots of mobile and desktop layouts, accessible labels, working interactions, persistence, error states and a short explanation. Rubric: HTML/CSS 30, responsive design and usability 25, JavaScript 30, verification and explanation 15.

Submit a deployed responsive React application, GitHub repository, README, portfolio case study, test evidence and known limitations. Demonstrate routing, components, state, forms and API/mock data. Rubric: functionality 30, design and accessibility 25, maintainable code 20, testing and deployment 15, demonstration 10.