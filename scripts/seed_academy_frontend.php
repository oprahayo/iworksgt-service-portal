<?php
declare(strict_types=1);
// CLI only; import new course content, never overwrite existing student work.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(2);}
$data=json_decode(<<<'COURSE_JSON'
[
  {
    "slug": "frontend-basic",
    "description": "iWorks Academy · Front-End Web Development, Part 1: foundations. 15 weeks, 45 instructor-led lessons (90 hours), HTML, CSS, responsive design, UI/UX, JavaScript, DOM, APIs and browser storage. Attend the virtual lesson, complete the practical task and mark the lesson complete. No prior coding experience required.",
    "modules": [
      {
        "title": "01 · Introduction to web development",
        "weeks": 1,
        "lessons": [
          {
            "title": "01. How websites and the internet work",
            "body": "Learning outcome\nA website is a collection of pages; a web application also lets people perform tasks. A browser requests resources from a server using HTTP or HTTPS. A domain is a human-readable address, DNS maps it to infrastructure, and hosting serves the files. Front-end means the interface running in the browser; back-end means server-side processing and data. HTML is structure, CSS appearance, JavaScript behavior.\n\nStep 1: Instructor explanation and demonstration\nOpen a familiar website. Identify the address bar, navigation, content and a form. Open developer tools and observe one Network request; compare the response with the page.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nSketch browser → DNS/server → response → page. Identify three front-end features and two possible server-side tasks on a shop website.\n\nQuick knowledge check\n[[check|Which technology describes the page structure?|HTML]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "Which technology describes the page structure?",
              "options": [
                "HTML",
                "CSS",
                "DNS"
              ],
              "answer": 0
            }
          },
          {
            "title": "02. Computer basics, files and developer setup",
            "body": "Learning outcome\nA folder groups related files. Extensions such as .html, .css and .js describe file types. A text editor changes source code, while a browser interprets it. Save files as plain text with correct extensions; use lowercase names without spaces. VS Code is a useful editor; no paid software is needed. The terminal runs commands in the current directory.\n\nStep 1: Instructor explanation and demonstration\nInstall or open VS Code and a browser. Create frontend-training, open the folder, create index.html, style.css and script.js. Explain cd and directory listing (ls or dir). Open index.html in the browser.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nCreate the three files independently, save them, locate the folder and reopen it in the editor. Show the difference between the source and browser output.\n\nQuick knowledge check\n[[check|Which tool displays the rendered web page?|Browser]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "Which tool displays the rendered web page?",
              "options": [
                "Browser",
                "File explorer",
                "Text editor"
              ],
              "answer": 0
            }
          },
          {
            "title": "03. Your first web page",
            "body": "Learning outcome\nHTML uses elements such as headings and paragraphs. Tags describe meaning; the document includes a doctype, html, head and body. The browser displays the body, while the title appears in the tab. Save and refresh after editing. A local file is not yet a publicly hosted website.\n\nStep 1: Instructor explanation and demonstration\nType <!doctype html>, <html lang=\"en\">, <head><meta charset=\"utf-8\"><title>My first page</title></head>, and <body><h1>Hello, world!</h1><p>I am learning web development.</p></body>, then close html. Open it and change the heading.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nBuild an introduction page with your own heading, two paragraphs and a page title. Explain what happens when you save and refresh. Do not copy the trainer's personal details.\n\nQuick knowledge check\n[[check|Where does the visible page content belong?|body]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "Where does the visible page content belong?",
              "options": [
                "body",
                "head",
                "title"
              ],
              "answer": 0
            }
          }
        ]
      },
      {
        "title": "02 · HTML fundamentals",
        "weeks": 2,
        "lessons": [
          {
            "title": "04. HTML document structure and attributes",
            "body": "Learning outcome\nElements have opening and closing tags except void elements. Attributes add information, such as lang or id. Correct nesting creates a tree. Use a doctype and a viewport meta tag for mobile rendering; declare UTF-8.\n\nStep 1: Instructor explanation and demonstration\nCreate a complete HTML document and deliberately misnest tags. Inspect the repaired DOM, then correct the source.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nBuild a valid document with lang, charset, viewport, title and one main heading.\n\nQuick knowledge check\n[[check|Which attribute declares the document language?|lang]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/HTML]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/HTML",
            "question": {
              "question": "Which attribute declares the document language?",
              "options": [
                "lang",
                "class",
                "href"
              ],
              "answer": 0
            }
          },
          {
            "title": "05. Text, headings and semantic meaning",
            "body": "Learning outcome\nHeading levels describe hierarchy, not text size. Use paragraphs for prose, strong for importance, em for emphasis and lists for grouped items. Semantic HTML communicates structure to browsers and assistive tools.\n\nStep 1: Instructor explanation and demonstration\nCreate a short article with h1, h2, p, strong and em. Compare semantic tags with arbitrary div elements.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nWrite a two-section article with one h1 and meaningful subheadings.\n\nQuick knowledge check\n[[check|Why use h2 for a subsection?|To express document hierarchy]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/HTML]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/HTML",
            "question": {
              "question": "Why use h2 for a subsection?",
              "options": [
                "To express document hierarchy",
                "To force orange text",
                "To create a link"
              ],
              "answer": 0
            }
          },
          {
            "title": "06. Links, images and file paths",
            "body": "Learning outcome\nAnchors use href; images use src and meaningful alt text. Relative paths resolve from the current file, absolute URLs include a scheme and host. Decorative images can have empty alt text. Avoid hotlinking media without permission.\n\nStep 1: Instructor explanation and demonstration\nCreate about.html and link it from index.html. Add a locally saved permitted image in images/. Test a broken path and repair it.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nBuild two linked pages and an image with suitable alt text.\n\nQuick knowledge check\n[[check|What attribute identifies an anchor destination?|href]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/HTML]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/HTML",
            "question": {
              "question": "What attribute identifies an anchor destination?",
              "options": [
                "href",
                "src",
                "alt"
              ],
              "answer": 0
            }
          },
          {
            "title": "07. Lists, tables and structured content",
            "body": "Learning outcome\nUse ul for unordered lists, ol for ordered steps, and dl for terms. Use tables for genuinely tabular data, with caption, th and scope where appropriate. Tables are not a page-layout technique.\n\nStep 1: Instructor explanation and demonstration\nCreate a recipe list and a course timetable table with headers. Inspect keyboard navigation and structure.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nMake a services price table and a list of booking steps.\n\nQuick knowledge check\n[[check|When is a table appropriate?|For rows and columns of related data]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/HTML]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/HTML",
            "question": {
              "question": "When is a table appropriate?",
              "options": [
                "For rows and columns of related data",
                "For every page layout",
                "For adding a background"
              ],
              "answer": 0
            }
          },
          {
            "title": "08. Forms and input controls",
            "body": "Learning outcome\nA form collects input; label associates a description with a control. Use appropriate types, required, name, select and textarea. GET can put values in the URL; POST sends data in the request body. HTML validation is not server-side security.\n\nStep 1: Instructor explanation and demonstration\nBuild a name/email/message form with label for matching id. Test required and email validation. Prevent real submission during practice.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nCreate a contact form with accessible labels and appropriate input types; explain why a server is needed to receive messages.\n\nQuick knowledge check\n[[check|What connects a label to a specific input?|Matching for and id]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/HTML]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/HTML",
            "question": {
              "question": "What connects a label to a specific input?",
              "options": [
                "Matching for and id",
                "Matching color",
                "Matching placeholder"
              ],
              "answer": 0
            }
          },
          {
            "title": "09. Semantic multi-page website",
            "body": "Learning outcome\nHeader, nav, main, article, section and footer help communicate page structure. Use consistent navigation and unique page titles. Validate the markup and test links; semantic elements do not automatically style a page.\n\nStep 1: Instructor explanation and demonstration\nBuild home, about and contact pages with consistent semantic structure. Open all internal links.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nCreate a three-page unstyled business site with an accessible contact form and navigation.\n\nQuick knowledge check\n[[check|Which element represents primary page content?|main]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/HTML]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/HTML",
            "question": {
              "question": "Which element represents primary page content?",
              "options": [
                "main",
                "footer",
                "head"
              ],
              "answer": 0
            }
          }
        ]
      },
      {
        "title": "03 · CSS fundamentals",
        "weeks": 2,
        "lessons": [
          {
            "title": "10. CSS syntax and selectors",
            "body": "Learning outcome\nCSS rules select elements and apply property:value declarations. Classes are reusable; IDs identify unique elements. External CSS links keep presentation separate from HTML. Inspect the applied rules in developer tools.\n\nStep 1: Instructor explanation and demonstration\nLink style.css with rel=\"stylesheet\". Style h1, .card and a button. Disable a rule in Inspect Element.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nApply three selectors and explain which elements each matches.\n\nQuick knowledge check\n[[check|What selects elements with class card?|.card]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/CSS]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/CSS",
            "question": {
              "question": "What selects elements with class card?",
              "options": [
                ".card",
                "#card",
                "card()"
              ],
              "answer": 0
            }
          },
          {
            "title": "11. Cascade, specificity and inheritance",
            "body": "Learning outcome\nWhen rules compete, origin, importance, cascade layers, specificity and source order affect the result. Some properties such as color inherit; margins generally do not. Prefer simple selectors and avoid unnecessary !important.\n\nStep 1: Instructor explanation and demonstration\nGive a paragraph competing element and class colors. Inspect the winning rule; then demonstrate inherited font-family.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nFix a conflicting style without !important and explain why it wins.\n\nQuick knowledge check\n[[check|Which typically has higher specificity?|A class selector]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/CSS]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/CSS",
            "question": {
              "question": "Which typically has higher specificity?",
              "options": [
                "A class selector",
                "A type selector",
                "A universal selector"
              ],
              "answer": 0
            }
          },
          {
            "title": "12. Colors, typography and units",
            "body": "Learning outcome\nUse hex, rgb or hsl colors; choose contrast for readable text. font-family, font-size, font-weight and line-height shape typography. rem relates to root font size; percentages depend on context; px is a CSS unit.\n\nStep 1: Instructor explanation and demonstration\nStyle headings and paragraphs with a limited palette and rem sizes. Compare a cramped line-height with a comfortable one.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nCreate a small style guide with text hierarchy, three colors and consistent spacing.\n\nQuick knowledge check\n[[check|What is rem relative to?|Root element font size]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/CSS]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/CSS",
            "question": {
              "question": "What is rem relative to?",
              "options": [
                "Root element font size",
                "Screen width",
                "Image resolution"
              ],
              "answer": 0
            }
          },
          {
            "title": "13. Box model and sizing",
            "body": "Learning outcome\nEvery element has content, padding, border and margin. border-box includes padding and border in specified width/height. max-width can prevent overly wide content. Margin separates boxes; padding is internal space.\n\nStep 1: Instructor explanation and demonstration\nInspect a card with width, padding, border and margin. Toggle box-sizing and observe dimensions.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nCreate three cards with equal padding and consistent margins. Explain their box model.\n\nQuick knowledge check\n[[check|Which property controls inner spacing?|padding]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/CSS]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/CSS",
            "question": {
              "question": "Which property controls inner spacing?",
              "options": [
                "padding",
                "margin",
                "z-index"
              ],
              "answer": 0
            }
          },
          {
            "title": "14. Display, positioning and overflow",
            "body": "Learning outcome\nBlock elements start on a new line; inline elements flow with text. Relative positioning offsets from normal position; absolute uses a containing block; fixed uses the viewport in typical cases; sticky follows scroll constraints. Overflow controls content outside its box.\n\nStep 1: Instructor explanation and demonstration\nCreate an image badge inside a relative card and an absolute badge. Test overflow and sticky header behavior.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nBuild a card with a badge and a sticky section heading without obscuring text.\n\nQuick knowledge check\n[[check|What establishes the common containing block for an absolute child?|A positioned ancestor]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/CSS]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/CSS",
            "question": {
              "question": "What establishes the common containing block for an absolute child?",
              "options": [
                "A positioned ancestor",
                "A random heading",
                "A font family"
              ],
              "answer": 0
            }
          },
          {
            "title": "15. Backgrounds, borders and interaction states",
            "body": "Learning outcome\nBackgrounds may be solid, gradients or images. Borders, radius and shadows distinguish surfaces. :hover, :focus-visible and :active indicate interaction; do not remove visible keyboard focus. Transitions interpolate compatible changes.\n\nStep 1: Instructor explanation and demonstration\nStyle a button with hover and focus-visible, a rounded card and a gradient header. Respect reduced-motion preference.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nMake a reusable button and card, then operate the button using keyboard navigation.\n\nQuick knowledge check\n[[check|Which state helps show keyboard focus?|:focus-visible]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/CSS]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/CSS",
            "question": {
              "question": "Which state helps show keyboard focus?",
              "options": [
                ":focus-visible",
                ":first-child",
                ":visited"
              ],
              "answer": 0
            }
          }
        ]
      },
      {
        "title": "04 · CSS layouts and responsive web design",
        "weeks": 2,
        "lessons": [
          {
            "title": "16. Flexbox foundations",
            "body": "Learning outcome\nFlexbox arranges items along one main axis. Set display:flex, flex-direction, gap, justify-content and align-items. Wrapping allows items to move to the next line. flex-grow and shrink control distribution.\n\nStep 1: Instructor explanation and demonstration\nCreate a navigation bar and a row of cards; switch from row to column and test gap.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nCreate a flexible header and centered card without absolute positioning.\n\nQuick knowledge check\n[[check|Which property sets spacing between flex items?|gap]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/CSS]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/CSS",
            "question": {
              "question": "Which property sets spacing between flex items?",
              "options": [
                "gap",
                "font-size",
                "alt"
              ],
              "answer": 0
            }
          },
          {
            "title": "17. CSS Grid",
            "body": "Learning outcome\nGrid controls rows and columns. Use grid-template-columns, fr units, repeat, minmax and gap. Grid is suitable for two-dimensional arrangements; Flexbox is often useful inside a grid item.\n\nStep 1: Instructor explanation and demonstration\nBuild a three-column gallery and compare repeat(3,1fr) with repeat(auto-fit,minmax(180px,1fr)).\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nCreate a gallery that fits narrow and wide containers without overflow.\n\nQuick knowledge check\n[[check|Which layout is designed for rows and columns together?|CSS Grid]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/CSS]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/CSS",
            "question": {
              "question": "Which layout is designed for rows and columns together?",
              "options": [
                "CSS Grid",
                "Inline text",
                "Float alone"
              ],
              "answer": 0
            }
          },
          {
            "title": "18. Media queries and mobile-first design",
            "body": "Learning outcome\nStart with narrow-screen styles and enhance at larger widths using min-width media queries. Breakpoints should reflect content needs, not specific phones. Include a viewport meta tag; avoid fixed-width layouts.\n\nStep 1: Instructor explanation and demonstration\nMake a one-column card list expand to two then three columns at chosen breakpoints. Use browser responsive mode.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nTest at 320, 768 and 1280 CSS pixels and document the layout changes.\n\nQuick knowledge check\n[[check|What is mobile-first CSS?|Base small-screen rules enhanced for wider screens]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/CSS]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/CSS",
            "question": {
              "question": "What is mobile-first CSS?",
              "options": [
                "Base small-screen rules enhanced for wider screens",
                "Desktop-only design",
                "A separate phone domain"
              ],
              "answer": 0
            }
          },
          {
            "title": "19. Responsive images and fluid sizing",
            "body": "Learning outcome\nUse max-width:100%, height:auto and appropriate intrinsic dimensions to avoid overflow and layout shifts. srcset and sizes help browsers select image resources. object-fit controls cropping; clamp can make spacing or typography fluid.\n\nStep 1: Instructor explanation and demonstration\nResize a hero image, compare cover and contain, and inspect image size in Network.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nMake a hero and gallery responsive without distorted images.\n\nQuick knowledge check\n[[check|Which declaration helps an image retain its proportions?|height:auto]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/CSS]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/CSS",
            "question": {
              "question": "Which declaration helps an image retain its proportions?",
              "options": [
                "height:auto",
                "height:1000px",
                "display:none"
              ],
              "answer": 0
            }
          },
          {
            "title": "20. Navigation and responsive page patterns",
            "body": "Learning outcome\nNavigation must stay usable on narrow screens and with keyboard input. A button can control an expandable menu; state should be communicated with aria-expanded when interactive. Use readable spacing and avoid hiding important actions.\n\nStep 1: Instructor explanation and demonstration\nBuild a responsive navigation layout with a simple wrap fallback. Sketch a mobile menu for later JavaScript enhancement.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nCreate header, hero, card section and footer that fit a phone screen.\n\nQuick knowledge check\n[[check|Which is preferable for a menu toggle?|A real button]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/CSS]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/CSS",
            "question": {
              "question": "Which is preferable for a menu toggle?",
              "options": [
                "A real button",
                "An image without a label",
                "A random paragraph"
              ],
              "answer": 0
            }
          },
          {
            "title": "21. Responsive layout debugging",
            "body": "Learning outcome\nTest actual content, long text and different viewport widths. Inspect computed dimensions, overflow and layout grids. Use min-width:0 on flex/grid children where necessary and avoid relying on horizontal scrolling.\n\nStep 1: Instructor explanation and demonstration\nFind and fix an overflowing card, a fixed-width image and an excessively long link.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nDeliver a responsive landing page with no unexpected horizontal scroll.\n\nQuick knowledge check\n[[check|What helps locate the cause of an overflow?|Inspect element dimensions in DevTools]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/CSS]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/CSS",
            "question": {
              "question": "What helps locate the cause of an overflow?",
              "options": [
                "Inspect element dimensions in DevTools",
                "Hide all content",
                "Increase every font size"
              ],
              "answer": 0
            }
          }
        ]
      },
      {
        "title": "05 · UI/UX and modern web design principles",
        "weeks": 1,
        "lessons": [
          {
            "title": "22. User needs, visual hierarchy and design brief",
            "body": "Learning outcome\nUI is the interface; UX concerns how people experience using it. Start with a user goal, audience and task flow. Visual hierarchy uses size, contrast, placement and space to show importance.\n\nStep 1: Instructor explanation and demonstration\nAnalyze a fictional business homepage; identify the main action and simplify its hierarchy.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nWrite a short brief for a local business with audience, goal, pages and primary call to action.\n\nQuick knowledge check\n[[check|What should drive a design brief?|User needs and goals]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "What should drive a design brief?",
              "options": [
                "User needs and goals",
                "Random decoration",
                "The number of animations"
              ],
              "answer": 0
            }
          },
          {
            "title": "23. Wireframes, typography and design systems",
            "body": "Learning outcome\nWireframes describe arrangement before polish. Use a consistent spacing scale, typography hierarchy, reusable components and a restrained palette. Figma or paper can support a simple mobile-first wireframe.\n\nStep 1: Instructor explanation and demonstration\nSketch a homepage on paper or in Figma; define a button, card and input pattern.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nCreate mobile and desktop wireframes and a simple component style sheet.\n\nQuick knowledge check\n[[check|What is a wireframe mainly for?|Planning structure and user flow]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "What is a wireframe mainly for?",
              "options": [
                "Planning structure and user flow",
                "Final server configuration",
                "Storing passwords"
              ],
              "answer": 0
            }
          },
          {
            "title": "24. Accessible, usable interface design",
            "body": "Learning outcome\nReadable contrast, descriptive labels, visible focus, meaningful heading order and comfortable targets improve usability. Color should not be the only state indicator. Use real content and test a user task.\n\nStep 1: Instructor explanation and demonstration\nReview a sample form for labels, contrast and focus. Ask a partner to find a service and contact link.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nRevise a wireframe after a simple usability test and explain three improvements.\n\nQuick knowledge check\n[[check|How should a required error be communicated?|Text and visible state, not color alone]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "How should a required error be communicated?",
              "options": [
                "Text and visible state, not color alone",
                "Only red color",
                "Only an animation"
              ],
              "answer": 0
            }
          }
        ]
      },
      {
        "title": "06 · HTML and CSS website project",
        "weeks": 1,
        "lessons": [
          {
            "title": "25. Project planning and content",
            "body": "Learning outcome\nTranslate a brief into a sitemap, page sections, asset list and acceptance criteria. Scope a realistic small website. Use original or licensed media and fictional business details.\n\nStep 1: Instructor explanation and demonstration\nPlan a three-page service website and write acceptance criteria: navigation, responsive cards, form labels and readable content.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nSubmit sitemap, wireframe and organized project folders.\n\nQuick knowledge check\n[[check|Why define acceptance criteria?|To verify the finished work]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "Why define acceptance criteria?",
              "options": [
                "To verify the finished work",
                "To avoid testing",
                "To increase page count"
              ],
              "answer": 0
            }
          },
          {
            "title": "26. Build and refine the website",
            "body": "Learning outcome\nCreate semantic pages, shared CSS, responsive layouts and consistent reusable styles. Separate structure from appearance and inspect each section as it is built.\n\nStep 1: Instructor explanation and demonstration\nImplement a header, hero, services grid and contact page with flexbox/grid.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nComplete the site and demonstrate mobile and desktop navigation.\n\nQuick knowledge check\n[[check|Which supports consistent styling across pages?|A shared stylesheet]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "Which supports consistent styling across pages?",
              "options": [
                "A shared stylesheet",
                "Duplicating random inline styles",
                "A different color on every page"
              ],
              "answer": 0
            }
          },
          {
            "title": "27. Project review and presentation",
            "body": "Learning outcome\nReview against requirements, validate links, inspect responsive layout, check keyboard access and document remaining limitations. A static contact form cannot deliver messages without a configured receiver.\n\nStep 1: Instructor explanation and demonstration\nPerform a live walkthrough, test at several widths, review source and fix two issues.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nPresent the site and submit source files or a repository; explain your design decisions.\n\nQuick knowledge check\n[[check|What should you do with a nonfunctional form backend?|Disclose the limitation and avoid claiming delivery]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "What should you do with a nonfunctional form backend?",
              "options": [
                "Disclose the limitation and avoid claiming delivery",
                "Claim emails are delivered",
                "Collect real private data anyway"
              ],
              "answer": 0
            }
          }
        ]
      },
      {
        "title": "07 · JavaScript fundamentals",
        "weeks": 2,
        "lessons": [
          {
            "title": "28. JavaScript and the console",
            "body": "Learning outcome\nJavaScript runs instructions in the browser. Link a script with defer or use a module. console.log helps inspect values. Distinguish syntax errors from unexpected results; read the first error message.\n\nStep 1: Instructor explanation and demonstration\nConnect script.js, log a greeting and perform a calculation. Introduce and repair a syntax error.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nMake three console outputs using strings and numbers.\n\nQuick knowledge check\n[[check|Which console method prints a diagnostic value?|console.log]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/JavaScript]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/JavaScript",
            "question": {
              "question": "Which console method prints a diagnostic value?",
              "options": [
                "console.log",
                "document.css",
                "html.print"
              ],
              "answer": 0
            }
          },
          {
            "title": "29. Variables, constants and data types",
            "body": "Learning outcome\nlet declares a reassignable binding; const prevents reassignment of the binding. Common values include strings, numbers, booleans, null and undefined; arrays and objects group values. typeof helps inspect types.\n\nStep 1: Instructor explanation and demonstration\nDeclare a name, price and inStock flag; compare a number with a numeric string.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nCreate variables for a fictional order and print their types.\n\nQuick knowledge check\n[[check|Which declares a binding that cannot be reassigned?|const]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/JavaScript]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/JavaScript",
            "question": {
              "question": "Which declares a binding that cannot be reassigned?",
              "options": [
                "const",
                "let",
                "return"
              ],
              "answer": 0
            }
          },
          {
            "title": "30. Operators and expressions",
            "body": "Learning outcome\nArithmetic calculates values, comparison produces booleans, logical operators combine conditions. Prefer === for strict equality. Template literals interpolate expressions. Understand numeric conversion and NaN.\n\nStep 1: Instructor explanation and demonstration\nCalculate quantity times price and a discount; compare 5 === '5' with 5 == '5'.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nWrite a receipt calculation with subtotal, discount and total.\n\nQuick knowledge check\n[[check|Which operator tests strict equality?|===]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/JavaScript]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/JavaScript",
            "question": {
              "question": "Which operator tests strict equality?",
              "options": [
                "===",
                "=",
                "+="
              ],
              "answer": 0
            }
          },
          {
            "title": "31. Conditions and decisions",
            "body": "Learning outcome\nif, else if and else select branches. Use logical operators to express rules and guard invalid input. A switch may suit multiple discrete values. Truthiness is not identical to equality.\n\nStep 1: Instructor explanation and demonstration\nWrite a grade classification with boundary cases and test invalid values.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nCreate a delivery fee rule and test three inputs.\n\nQuick knowledge check\n[[check|What does if evaluate?|A condition]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/JavaScript]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/JavaScript",
            "question": {
              "question": "What does if evaluate?",
              "options": [
                "A condition",
                "A stylesheet",
                "A file extension"
              ],
              "answer": 0
            }
          },
          {
            "title": "32. Loops and iteration",
            "body": "Learning outcome\nfor loops use initialization, condition and update; for...of iterates iterable values. while loops repeat while a condition holds. Avoid infinite loops and test boundaries.\n\nStep 1: Instructor explanation and demonstration\nPrint numbers 1 to 5; iterate a product list; accumulate a total.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nGenerate a multiplication table and calculate the total of an array.\n\nQuick knowledge check\n[[check|What prevents a typical counted loop from running forever?|A terminating condition and update]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/JavaScript]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/JavaScript",
            "question": {
              "question": "What prevents a typical counted loop from running forever?",
              "options": [
                "A terminating condition and update",
                "More CSS",
                "A longer string"
              ],
              "answer": 0
            }
          },
          {
            "title": "33. Functions, parameters and return values",
            "body": "Learning outcome\nA function groups reusable behavior. Parameters receive inputs; return gives a result. Local variables have scope. Distinguish calling a function from referring to it.\n\nStep 1: Instructor explanation and demonstration\nWrite calculateTotal(price,quantity), return the result and call it with different values.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nWrite three small functions for total, discount and greeting; test them with examples.\n\nQuick knowledge check\n[[check|What sends a value back to the caller?|return]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/JavaScript]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/JavaScript",
            "question": {
              "question": "What sends a value back to the caller?",
              "options": [
                "return",
                "console.log only",
                "let"
              ],
              "answer": 0
            }
          }
        ]
      },
      {
        "title": "08 · Intermediate JavaScript",
        "weeks": 2,
        "lessons": [
          {
            "title": "34. Arrays and common methods",
            "body": "Learning outcome\nArrays are ordered collections with zero-based indexes. push/pop mutate arrays; map transforms, filter selects and find returns a matching element. Some methods return new arrays.\n\nStep 1: Instructor explanation and demonstration\nBuild a product array, map names, filter in-stock items and find one ID.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nCreate a list of prices and derive those above a threshold without modifying the original.\n\nQuick knowledge check\n[[check|Which method returns elements matching a condition?|filter]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/JavaScript]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/JavaScript",
            "question": {
              "question": "Which method returns elements matching a condition?",
              "options": [
                "filter",
                "join",
                "push"
              ],
              "answer": 0
            }
          },
          {
            "title": "35. Objects and nested data",
            "body": "Learning outcome\nObjects contain named properties; access them with dot or bracket notation. Arrays of objects model real UI data. Destructuring extracts values; optional chaining handles missing properties.\n\nStep 1: Instructor explanation and demonstration\nCreate an order with customer, items and status; read and update properties.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nModel three products and display names and prices in the console.\n\nQuick knowledge check\n[[check|Which is useful for safely reading an optional nested property?|Optional chaining]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/JavaScript]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/JavaScript",
            "question": {
              "question": "Which is useful for safely reading an optional nested property?",
              "options": [
                "Optional chaining",
                "A CSS selector",
                "An HTML comment"
              ],
              "answer": 0
            }
          },
          {
            "title": "36. Scope, callbacks and higher-order functions",
            "body": "Learning outcome\nBlock scope limits let/const; closures remember lexical bindings. A callback is a function passed to another function. Arrow functions offer shorter syntax but have different this behavior.\n\nStep 1: Instructor explanation and demonstration\nPass a callback to map and create a counter closure. Explain why a callback is not called until the receiving code uses it.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nWrite a function accepting a transformation callback and test two transformations.\n\nQuick knowledge check\n[[check|What is a callback?|A function passed for another operation to use]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/JavaScript]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/JavaScript",
            "question": {
              "question": "What is a callback?",
              "options": [
                "A function passed for another operation to use",
                "A browser cache",
                "A CSS declaration"
              ],
              "answer": 0
            }
          },
          {
            "title": "37. Modern JavaScript syntax",
            "body": "Learning outcome\nUse destructuring, spread, rest parameters, template literals and optional chaining to express common tasks. Spread makes shallow copies, not deep copies. Default parameters apply to undefined inputs.\n\nStep 1: Instructor explanation and demonstration\nCopy an object and override one property; destructure an array; use a default parameter.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nBuild a function that creates a new updated product object without changing the original.\n\nQuick knowledge check\n[[check|What does object spread normally create?|A shallow copy of enumerable own properties]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/JavaScript]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/JavaScript",
            "question": {
              "question": "What does object spread normally create?",
              "options": [
                "A shallow copy of enumerable own properties",
                "A guaranteed deep clone",
                "A server database"
              ],
              "answer": 0
            }
          },
          {
            "title": "38. Modules and error handling",
            "body": "Learning outcome\nES modules use export/import and explicit file paths. Use try/catch for recoverable exceptions and throw meaningful errors. Avoid catching errors silently. Serve module projects via a local server.\n\nStep 1: Instructor explanation and demonstration\nMove calculation helpers into a separate module, import them and handle invalid numeric inputs.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nCreate two modules with named exports and clear error messages.\n\nQuick knowledge check\n[[check|Which keyword exposes a module binding?|export]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/JavaScript]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/JavaScript",
            "question": {
              "question": "Which keyword exposes a module binding?",
              "options": [
                "export",
                "href",
                "className"
              ],
              "answer": 0
            }
          },
          {
            "title": "39. Problem solving and debugging",
            "body": "Learning outcome\nBreak a problem into inputs, outputs, rules and edge cases. Use pseudocode, small functions, console inspection and breakpoints. Verify with examples instead of trusting an apparent correct result.\n\nStep 1: Instructor explanation and demonstration\nTrace a shopping cart calculation with breakpoints and test zero, negative and decimal inputs.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nSolve a simple cart total challenge and provide five test cases.\n\nQuick knowledge check\n[[check|What is an edge case?|An input near a boundary or unusual condition]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/JavaScript]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/JavaScript",
            "question": {
              "question": "What is an edge case?",
              "options": [
                "An input near a boundary or unusual condition",
                "A decorative border",
                "A hosting invoice"
              ],
              "answer": 0
            }
          }
        ]
      },
      {
        "title": "09 · DOM manipulation and browser events",
        "weeks": 1,
        "lessons": [
          {
            "title": "40. DOM selection and content updates",
            "body": "Learning outcome\nThe DOM is the browser's object representation of HTML. querySelector selects an element; textContent safely sets plain text. createElement builds nodes. Avoid inserting untrusted HTML through innerHTML.\n\nStep 1: Instructor explanation and demonstration\nSelect a heading, change textContent and append a list item using createElement.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nBuild a dynamic list from an array and inspect the resulting DOM.\n\nQuick knowledge check\n[[check|Which property safely displays a user-provided plain string?|textContent]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "Which property safely displays a user-provided plain string?",
              "options": [
                "textContent",
                "innerHTML",
                "outerHTML"
              ],
              "answer": 0
            }
          },
          {
            "title": "41. Events, forms and validation",
            "body": "Learning outcome\naddEventListener registers an event handler. click, input and submit respond to interaction. preventDefault can stop a form's default navigation. Validate for usability; server validation is still required for real submissions.\n\nStep 1: Instructor explanation and demonstration\nBuild a counter and a form with a submit handler that displays a local confirmation.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nMake a to-do form with empty-input validation and keyboard submission.\n\nQuick knowledge check\n[[check|Which event is useful for handling an entire form submission?|submit]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "Which event is useful for handling an entire form submission?",
              "options": [
                "submit",
                "resize",
                "load only"
              ],
              "answer": 0
            }
          },
          {
            "title": "42. Interactive website project",
            "body": "Learning outcome\nSeparate state, rendering and events. Keep a single source of truth for a list. Add, remove and filter items; use event delegation when suitable. Manage empty states and keyboard usability.\n\nStep 1: Instructor explanation and demonstration\nBuild a to-do list using an array and a render function; add delete and completed states.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nCreate a working task manager and explain its state and events.\n\nQuick knowledge check\n[[check|What should rendering derive from?|Application state]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "What should rendering derive from?",
              "options": [
                "Application state",
                "Random HTML strings",
                "A server password"
              ],
              "answer": 0
            }
          }
        ]
      },
      {
        "title": "10 · APIs, asynchronous JavaScript and browser storage",
        "weeks": 1,
        "lessons": [
          {
            "title": "43. HTTP, JSON and asynchronous operations",
            "body": "Learning outcome\nHTTP methods express requests; status codes indicate outcomes. JSON represents structured data. Promises represent eventual results; async/await makes promise-based code easier to read. A fetch can resolve even when HTTP returns an error.\n\nStep 1: Instructor explanation and demonstration\nFetch a public practice endpoint or a local JSON file; check response.ok and parse JSON. Explain loading and error states.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nLoad sample data and handle success, empty and failed responses.\n\nQuick knowledge check\n[[check|What should you check before treating fetch as successful?|response.ok]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/JavaScript]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/JavaScript",
            "question": {
              "question": "What should you check before treating fetch as successful?",
              "options": [
                "response.ok",
                "Font color",
                "Screen brightness"
              ],
              "answer": 0
            }
          },
          {
            "title": "44. API integration and safe data handling",
            "body": "Learning outcome\nBuild UI from API data, handle slow networks and invalid responses, and understand CORS as browser policy. Never embed privileged API keys in front-end code. Use authorized public endpoints or mock data.\n\nStep 1: Instructor explanation and demonstration\nCreate a search interface using a public no-secret endpoint or mock JSON. Add a loading message and error retry.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nBuild a searchable results list with loading, empty and error states.\n\nQuick knowledge check\n[[check|Where should privileged API credentials live?|A protected server-side environment]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/JavaScript]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/JavaScript",
            "question": {
              "question": "Where should privileged API credentials live?",
              "options": [
                "A protected server-side environment",
                "Public JavaScript",
                "A public GitHub README"
              ],
              "answer": 0
            }
          },
          {
            "title": "45. Local storage and data project",
            "body": "Learning outcome\nlocalStorage stores strings by origin; JSON.stringify/parse serializes objects. sessionStorage lasts for a tab session. Storage is not an appropriate place for secrets or sensitive records. Handle missing or malformed saved data.\n\nStep 1: Instructor explanation and demonstration\nPersist the task list, reload, recover from invalid JSON and add a clear-data action.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nExtend the task manager with persistence and an explicit reset.\n\nQuick knowledge check\n[[check|Why avoid storing sensitive tokens in localStorage?|Scripts on the origin can access it]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Web/JavaScript]]",
            "url": "https://developer.mozilla.org/en-US/docs/Web/JavaScript",
            "question": {
              "question": "Why avoid storing sensitive tokens in localStorage?",
              "options": [
                "Scripts on the origin can access it",
                "It is always encrypted",
                "It is never readable"
              ],
              "answer": 0
            }
          }
        ]
      }
    ],
    "project": "Submit the responsive multi-page website and JavaScript task manager. Include source files, screenshots of mobile and desktop layouts, accessible labels, working interactions, persistence, error states and a short explanation. Rubric: HTML/CSS 30, responsive design and usability 25, JavaScript 30, verification and explanation 15."
  },
  {
    "slug": "frontend-advanced",
    "description": "iWorks Academy · Front-End Web Development, Part 2: professional application development. 9 weeks, 27 instructor-led lessons (54 hours). Git/GitHub, deployment, npm/Vite, TypeScript, React, accessibility, testing, performance, portfolio and capstone. Complete Part 1 or demonstrate equivalent fundamentals first.",
    "modules": [
      {
        "title": "11 · Git, GitHub and deployment",
        "weeks": 1,
        "lessons": [
          {
            "title": "46. Version control and Git workflow",
            "body": "Learning outcome\nGit tracks snapshots of files. A repository has a working tree, staging area and commit history. git status, add, commit, log and diff help manage changes. Use .gitignore for generated files and secrets.\n\nStep 1: Instructor explanation and demonstration\nInitialize a practice repository, stage and commit a small site, then inspect the diff after editing.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nCreate three meaningful commits and explain what each records.\n\nQuick knowledge check\n[[check|What does git commit record?|A snapshot of staged changes]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://docs.github.com/en/get-started]]",
            "url": "https://docs.github.com/en/get-started",
            "question": {
              "question": "What does git commit record?",
              "options": [
                "A snapshot of staged changes",
                "A website domain",
                "A browser session"
              ],
              "answer": 0
            }
          },
          {
            "title": "47. GitHub, branches and collaboration",
            "body": "Learning outcome\nGitHub hosts Git repositories. Remote branches, push, pull and pull requests support collaboration. A branch isolates changes. Resolve conflicts by understanding both changes; never commit credentials.\n\nStep 1: Instructor explanation and demonstration\nCreate a practice branch, change a heading, merge or open a pull request, and inspect history.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nPush an authorized repository with README, .gitignore and feature branch.\n\nQuick knowledge check\n[[check|Why create a feature branch?|To isolate work for review]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://docs.github.com/en/get-started]]",
            "url": "https://docs.github.com/en/get-started",
            "question": {
              "question": "Why create a feature branch?",
              "options": [
                "To isolate work for review",
                "To erase commit history",
                "To hide leaked passwords"
              ],
              "answer": 0
            }
          },
          {
            "title": "48. Publish a static website",
            "body": "Learning outcome\nA deployment serves a built or static site to users. Use a suitable static hosting service such as GitHub Pages; configure paths correctly. HTTPS protects transport. Inspect deployed links and mobile behavior; DNS and custom domains are optional.\n\nStep 1: Instructor explanation and demonstration\nPublish the HTML/CSS project through an available static host and test the public URL.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nSubmit a deployed URL, repository and README explaining local setup.\n\nQuick knowledge check\n[[check|What verifies a successful deployment?|Opening and testing the deployed site]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://docs.github.com/en/get-started]]",
            "url": "https://docs.github.com/en/get-started",
            "question": {
              "question": "What verifies a successful deployment?",
              "options": [
                "Opening and testing the deployed site",
                "Only running git add",
                "Only buying a domain"
              ],
              "answer": 0
            }
          }
        ]
      },
      {
        "title": "12 · Modern JavaScript development tools",
        "weeks": 1,
        "lessons": [
          {
            "title": "49. Node.js, npm and package management",
            "body": "Learning outcome\nNode.js executes JavaScript outside the browser. npm installs dependencies and runs scripts; package.json describes a project, and a lockfile records dependency resolution. Use a supported Node version and review package trust.\n\nStep 1: Instructor explanation and demonstration\nInstall or open Node, verify node and npm versions, initialize a practice project and run an npm script.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nExplain dependencies versus devDependencies and create a working package script.\n\nQuick knowledge check\n[[check|Which file normally declares npm scripts?|package.json]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://vite.dev/guide/]]",
            "url": "https://vite.dev/guide/",
            "question": {
              "question": "Which file normally declares npm scripts?",
              "options": [
                "package.json",
                "index.html",
                "style.css"
              ],
              "answer": 0
            }
          },
          {
            "title": "50. Vite, development server and builds",
            "body": "Learning outcome\nVite provides a development server and production build. Development convenience differs from optimized output. Environment variables exposed to browser code are public. Use the official setup instructions for the installed version.\n\nStep 1: Instructor explanation and demonstration\nCreate a vanilla Vite project, run npm install, npm run dev and npm run build; inspect the output directory.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nMove a small JS project into Vite and demonstrate its production build.\n\nQuick knowledge check\n[[check|Which output is deployed to static hosting?|The production build output]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://vite.dev/guide/]]",
            "url": "https://vite.dev/guide/",
            "question": {
              "question": "Which output is deployed to static hosting?",
              "options": [
                "The production build output",
                "node_modules alone",
                "Private environment secrets"
              ],
              "answer": 0
            }
          },
          {
            "title": "51. Code quality and project organization",
            "body": "Learning outcome\nSeparate components, utilities, assets and styles. Format consistently, lint when useful and keep dependencies minimal. A README explains installation and scripts. Review AI-generated code before using it.\n\nStep 1: Instructor explanation and demonstration\nRefactor a messy small app into modules, run lint if configured, and document commands.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nSubmit a clean Vite project with a reproducible build and README.\n\nQuick knowledge check\n[[check|Why keep a lockfile?|To support reproducible dependency installation]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://vite.dev/guide/]]",
            "url": "https://vite.dev/guide/",
            "question": {
              "question": "Why keep a lockfile?",
              "options": [
                "To support reproducible dependency installation",
                "To store API passwords",
                "To hide source code"
              ],
              "answer": 0
            }
          }
        ]
      },
      {
        "title": "13 · TypeScript fundamentals",
        "weeks": 1,
        "lessons": [
          {
            "title": "52. Types, inference and function signatures",
            "body": "Learning outcome\nTypeScript checks types during development and compiles to JavaScript. Use string, number, boolean and inferred types. Annotate function parameters and return values when useful. Types do not validate real external data at runtime.\n\nStep 1: Instructor explanation and demonstration\nCreate a typed function, provoke a type error and correct it. Compare inferred and annotated types.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nWrite typed price and formatting functions.\n\nQuick knowledge check\n[[check|What happens to TypeScript types at runtime?|They are generally erased during compilation]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://www.typescriptlang.org/docs/handbook/intro.html]]",
            "url": "https://www.typescriptlang.org/docs/handbook/intro.html",
            "question": {
              "question": "What happens to TypeScript types at runtime?",
              "options": [
                "They are generally erased during compilation",
                "They encrypt data",
                "They create a database"
              ],
              "answer": 0
            }
          },
          {
            "title": "53. Interfaces, unions and narrowing",
            "body": "Learning outcome\nInterfaces and type aliases describe shapes. Union types represent alternatives; narrowing checks which alternative applies. Optional properties may be absent. Avoid any when a safe type is available.\n\nStep 1: Instructor explanation and demonstration\nModel Product and a loading/success/error union. Narrow a value with a discriminator.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nType an array of products and an API-result union.\n\nQuick knowledge check\n[[check|What does a union type represent?|One of several possible types]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://www.typescriptlang.org/docs/handbook/intro.html]]",
            "url": "https://www.typescriptlang.org/docs/handbook/intro.html",
            "question": {
              "question": "What does a union type represent?",
              "options": [
                "One of several possible types",
                "A single CSS rule",
                "A network port"
              ],
              "answer": 0
            }
          },
          {
            "title": "54. Typed modules and practical migration",
            "body": "Learning outcome\nUse TypeScript modules and compiler settings. Convert incrementally, keep strict checks, and validate external JSON before assuming its shape. Generic functions describe reusable relationships.\n\nStep 1: Instructor explanation and demonstration\nConvert one Vite utility to TypeScript and handle unknown JSON with a runtime check.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nMigrate a small task list or calculator to typed modules and build it.\n\nQuick knowledge check\n[[check|Why validate external JSON even with TypeScript?|Runtime data can differ from declared types]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://www.typescriptlang.org/docs/handbook/intro.html]]",
            "url": "https://www.typescriptlang.org/docs/handbook/intro.html",
            "question": {
              "question": "Why validate external JSON even with TypeScript?",
              "options": [
                "Runtime data can differ from declared types",
                "TypeScript automatically repairs servers",
                "JSON cannot contain errors"
              ],
              "answer": 0
            }
          }
        ]
      },
      {
        "title": "14 · React fundamentals",
        "weeks": 2,
        "lessons": [
          {
            "title": "55. Components and JSX",
            "body": "Learning outcome\nReact builds interfaces from reusable components. JSX describes UI with JavaScript expressions and HTML-like syntax. Component names begin with uppercase letters. Keep rendering predictable and use semantic elements.\n\nStep 1: Instructor explanation and demonstration\nCreate a React project with Vite and make Header and ServiceCard components.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nBuild a page from at least three components.\n\nQuick knowledge check\n[[check|What is a React component?|A reusable unit of UI]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://react.dev/learn]]",
            "url": "https://react.dev/learn",
            "question": {
              "question": "What is a React component?",
              "options": [
                "A reusable unit of UI",
                "A database table",
                "A DNS record"
              ],
              "answer": 0
            }
          },
          {
            "title": "56. Props and composition",
            "body": "Learning outcome\nProps pass data from a parent to a child; treat them as read-only. Children enable composition. Keep components focused and reuse them rather than duplicating markup.\n\nStep 1: Instructor explanation and demonstration\nPass title, price and description to a card and render multiple cards.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nCreate reusable Button and ProductCard components with props.\n\nQuick knowledge check\n[[check|How does a parent usually pass data to a child?|Props]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://react.dev/learn]]",
            "url": "https://react.dev/learn",
            "question": {
              "question": "How does a parent usually pass data to a child?",
              "options": [
                "Props",
                "DNS",
                "CSS inheritance only"
              ],
              "answer": 0
            }
          },
          {
            "title": "57. State and events",
            "body": "Learning outcome\nuseState stores component state; updating state schedules rendering. Use event handlers to respond to users. Do not mutate arrays or objects in state directly; use functional updates when derived from previous state.\n\nStep 1: Instructor explanation and demonstration\nBuild a counter and toggle; add an item immutably to state.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nCreate an interactive quantity selector with valid limits.\n\nQuick knowledge check\n[[check|Which hook stores local component state?|useState]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://react.dev/learn]]",
            "url": "https://react.dev/learn",
            "question": {
              "question": "Which hook stores local component state?",
              "options": [
                "useState",
                "useStyle",
                "useHTML"
              ],
              "answer": 0
            }
          },
          {
            "title": "58. Lists, keys and conditional rendering",
            "body": "Learning outcome\nMap arrays to components and assign stable keys from data identifiers. Conditional rendering displays suitable UI for loading, empty or other states. Avoid array indexes as keys for changing lists.\n\nStep 1: Instructor explanation and demonstration\nRender a filtered product list with stable IDs and an empty message.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nBuild filterable cards and explain how keys help reconciliation.\n\nQuick knowledge check\n[[check|What makes a useful list key?|A stable unique item identifier]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://react.dev/learn]]",
            "url": "https://react.dev/learn",
            "question": {
              "question": "What makes a useful list key?",
              "options": [
                "A stable unique item identifier",
                "A random value every render",
                "The same key for every item"
              ],
              "answer": 0
            }
          },
          {
            "title": "59. React forms and validation",
            "body": "Learning outcome\nControlled inputs derive their value from state and update through onChange. Submit handlers validate and process values. Use labels and accessible errors. Avoid storing derived values unnecessarily.\n\nStep 1: Instructor explanation and demonstration\nBuild a controlled contact form with inline validation and no real message sending.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nCreate a React form with name, email and clear error messages.\n\nQuick knowledge check\n[[check|What controls a controlled input's displayed value?|React state]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://react.dev/learn]]",
            "url": "https://react.dev/learn",
            "question": {
              "question": "What controls a controlled input's displayed value?",
              "options": [
                "React state",
                "A random DOM edit",
                "The domain name"
              ],
              "answer": 0
            }
          },
          {
            "title": "60. Effects and lifecycle thinking",
            "body": "Learning outcome\nuseEffect synchronizes with external systems after rendering. Dependencies determine when it reruns; cleanup removes subscriptions or cancels stale work. Avoid using effects for simple derived calculations.\n\nStep 1: Instructor explanation and demonstration\nCreate an effect for document title and a request with cleanup; compare with derived filtered data.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nBuild a small component that loads mock data and handles errors without stale updates.\n\nQuick knowledge check\n[[check|What is a good use of an effect?|Synchronizing with an external system]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://react.dev/learn]]",
            "url": "https://react.dev/learn",
            "question": {
              "question": "What is a good use of an effect?",
              "options": [
                "Synchronizing with an external system",
                "Computing every simple expression",
                "Changing props directly"
              ],
              "answer": 0
            }
          }
        ]
      },
      {
        "title": "15 · React application development",
        "weeks": 1,
        "lessons": [
          {
            "title": "61. Routing and application structure",
            "body": "Learning outcome\nClient-side routing maps URLs to views and supports navigation without full reloads. Use an appropriate routing library and documented APIs. Handle not-found pages and refresh/deep links on the deployed host.\n\nStep 1: Instructor explanation and demonstration\nBuild home, products and detail routes with navigation and a not-found view.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nCreate a multi-view React application and test direct navigation.\n\nQuick knowledge check\n[[check|Why handle unknown routes?|To show a useful not-found page]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://react.dev/learn]]",
            "url": "https://react.dev/learn",
            "question": {
              "question": "Why handle unknown routes?",
              "options": [
                "To show a useful not-found page",
                "To expose private routes",
                "To remove navigation"
              ],
              "answer": 0
            }
          },
          {
            "title": "62. Shared state and API-driven UI",
            "body": "Learning outcome\nLift state to the nearest common parent when components share it. Context can distribute appropriate shared values; avoid excessive global state. Load data with clear status and validate API responses.\n\nStep 1: Instructor explanation and demonstration\nBuild a shared cart or favorites state; fetch mock products and show loading/error states.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nConnect a list and summary through shared state and implement a retry action.\n\nQuick knowledge check\n[[check|When is lifting state useful?|When sibling components need the same data]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://react.dev/learn]]",
            "url": "https://react.dev/learn",
            "question": {
              "question": "When is lifting state useful?",
              "options": [
                "When sibling components need the same data",
                "Whenever a font changes",
                "To hide every variable"
              ],
              "answer": 0
            }
          },
          {
            "title": "63. React application project",
            "body": "Learning outcome\nCombine routing, reusable components, forms, state and API data into one coherent application. Test mobile layouts, empty states and errors. Avoid storing payment or credential secrets in the browser.\n\nStep 1: Instructor explanation and demonstration\nReview a fictional product catalog or service dashboard, implement a small feature and create a production build.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nDeploy a functional React project with accessible navigation, search/filter, state and README.\n\nQuick knowledge check\n[[check|What should be tested beyond the successful data response?|Loading, empty and error states]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://react.dev/learn]]",
            "url": "https://react.dev/learn",
            "question": {
              "question": "What should be tested beyond the successful data response?",
              "options": [
                "Loading, empty and error states",
                "Only logo size",
                "Only the developer's screen"
              ],
              "answer": 0
            }
          }
        ]
      },
      {
        "title": "16 · Accessibility, SEO, testing and performance",
        "weeks": 1,
        "lessons": [
          {
            "title": "64. Accessibility and SEO fundamentals",
            "body": "Learning outcome\nUse semantic HTML, labels, descriptive links, alternative text, focus order and sufficient contrast. SEO uses meaningful titles, useful content, crawlable links and metadata; indexing is not guaranteed. Accessible design benefits many users.\n\nStep 1: Instructor explanation and demonstration\nAudit a project using keyboard navigation and an accessibility checker; inspect title and headings.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nFix three accessibility issues and add meaningful title/description metadata.\n\nQuick knowledge check\n[[check|What should a decorative image usually use?|Empty alt text]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "What should a decorative image usually use?",
              "options": [
                "Empty alt text",
                "A random file name as alt",
                "A fake description"
              ],
              "answer": 0
            }
          },
          {
            "title": "65. Testing, debugging and front-end security",
            "body": "Learning outcome\nTest pure functions, components and user flows. Include normal, edge and error cases; manually verify on browsers and devices. Treat external input as untrusted; avoid unsafe HTML, leaked secrets and unauthorized data.\n\nStep 1: Instructor explanation and demonstration\nWrite simple assertions or use a test runner; inspect Console and Network. Demonstrate safe text rendering.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nAdd tests for calculations, form validation and one main UI interaction.\n\nQuick knowledge check\n[[check|What is a good security default for displaying untrusted text?|Render as text rather than raw HTML]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "What is a good security default for displaying untrusted text?",
              "options": [
                "Render as text rather than raw HTML",
                "Insert into innerHTML",
                "Trust all API responses"
              ],
              "answer": 0
            }
          },
          {
            "title": "66. Performance and final release checks",
            "body": "Learning outcome\nMeasure before optimizing. Reduce large assets, reserve image dimensions, lazy-load noncritical images and avoid needless dependencies. Inspect network and performance tools; build and test actual output.\n\nStep 1: Instructor explanation and demonstration\nRun a browser audit, inspect large requests, compress an image and compare before/after.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nCreate a release checklist covering performance, accessibility, links, errors and deployment.\n\nQuick knowledge check\n[[check|What should guide optimization?|Measured bottlenecks]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "What should guide optimization?",
              "options": [
                "Measured bottlenecks",
                "Random deletion of files",
                "Only a visual preference"
              ],
              "answer": 0
            }
          }
        ]
      },
      {
        "title": "17 · Professional portfolio and final capstone project",
        "weeks": 2,
        "lessons": [
          {
            "title": "67. Portfolio strategy and professional presentation",
            "body": "Learning outcome\nA portfolio demonstrates actual work and reasoning. Include clear project summaries, live links, repositories, responsibilities and limitations. Do not claim features you did not build.\n\nStep 1: Instructor explanation and demonstration\nReview a fictional portfolio and draft case studies for the static and React projects.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nWrite two honest project case studies and sketch a portfolio page.\n\nQuick knowledge check\n[[check|What makes a portfolio credible?|Verifiable projects and clear responsibilities]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "What makes a portfolio credible?",
              "options": [
                "Verifiable projects and clear responsibilities",
                "Invented client claims",
                "Copied screenshots"
              ],
              "answer": 0
            }
          },
          {
            "title": "68. Capstone brief and architecture",
            "body": "Learning outcome\nChoose a realistic front-end project such as a service booking UI, product catalog or learning dashboard. Define user stories, data model, routes, components and acceptance criteria. Use mock services for unavailable backends.\n\nStep 1: Instructor explanation and demonstration\nCreate a capstone plan and break it into a small prioritized backlog.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nSubmit wireframes, requirements, data model and implementation milestones.\n\nQuick knowledge check\n[[check|What defines completion of a user story?|Testable acceptance criteria]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "What defines completion of a user story?",
              "options": [
                "Testable acceptance criteria",
                "Unlimited features",
                "A new logo"
              ],
              "answer": 0
            }
          },
          {
            "title": "69. Capstone implementation: structure and design",
            "body": "Learning outcome\nBuild the layout and component structure first. Use semantic markup, responsive CSS and consistent visual tokens. Establish routing and sample data before complex interactions.\n\nStep 1: Instructor explanation and demonstration\nImplement the main screens, navigation and responsive component system.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nComplete the visual structure and test narrow, medium and wide screens.\n\nQuick knowledge check\n[[check|Why build reusable components?|Consistency and maintainability]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "Why build reusable components?",
              "options": [
                "Consistency and maintainability",
                "To avoid writing HTML altogether",
                "To hide all bugs"
              ],
              "answer": 0
            }
          },
          {
            "title": "70. Capstone implementation: behavior and data",
            "body": "Learning outcome\nAdd validated forms, filtering, state management and API or mock data integration. Provide loading, empty and error feedback. Do not simulate successful real payments or sensitive submissions as if they were live.\n\nStep 1: Instructor explanation and demonstration\nImplement the highest-priority user flow and demonstrate failure handling.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nComplete core interactions and document which integrations are mocked.\n\nQuick knowledge check\n[[check|How should unavailable backend behavior be represented?|Clearly labeled mock or limitation]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "How should unavailable backend behavior be represented?",
              "options": [
                "Clearly labeled mock or limitation",
                "Fake confirmed transactions",
                "A hidden error"
              ],
              "answer": 0
            }
          },
          {
            "title": "71. Capstone quality review and deployment",
            "body": "Learning outcome\nTest functionality, accessibility, mobile design, performance and code quality. Record defects and fix high-priority ones. Build and deploy from a clean repository; verify the deployed URL and instructions.\n\nStep 1: Instructor explanation and demonstration\nPerform a structured review, run production build and test the hosted site.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nSubmit a live demo, source repository, test results and known limitations.\n\nQuick knowledge check\n[[check|What should be verified after deployment?|Real hosted user flows and links]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "What should be verified after deployment?",
              "options": [
                "Real hosted user flows and links",
                "Only the local screenshot",
                "Only the commit title"
              ],
              "answer": 0
            }
          },
          {
            "title": "72. Final demonstration and next steps",
            "body": "Learning outcome\nExplain the problem, architecture, key implementation choices, tests and tradeoffs. Demonstrate the application live and answer questions. Identify improvements and a learning plan; certification follows Academy policy.\n\nStep 1: Instructor explanation and demonstration\nPresent the capstone, review rubric and ask the learner to explain a component, CSS layout and JS event.\n\nStep 2: Guided practice\nRepeat the demonstration together. Ask the learner to explain each change, predict the result and verify it in the browser or developer tools before moving on.\n\nTry it yourself\nSubmit portfolio, capstone source/live URL and reflection; complete final instructor review.\n\nQuick knowledge check\n[[check|What demonstrates understanding most directly?|Explaining and modifying your own working code]]\n\nCompletion checkpoint\nComplete this lesson only after the virtual class, the practical task and a short explanation of what you learned. Save your work in the course project folder.\n\nFurther reading\n[[source|https://developer.mozilla.org/en-US/docs/Learn_web_development/]]",
            "url": "https://developer.mozilla.org/en-US/docs/Learn_web_development/",
            "question": {
              "question": "What demonstrates understanding most directly?",
              "options": [
                "Explaining and modifying your own working code",
                "Memorizing library names",
                "Copying another project"
              ],
              "answer": 0
            }
          }
        ]
      }
    ],
    "project": "Submit a deployed responsive React application, GitHub repository, README, portfolio case study, test evidence and known limitations. Demonstrate routing, components, state, forms and API/mock data. Rubric: functionality 30, design and accessibility 25, maintainable code 20, testing and deployment 15, demonstration 10."
  }
]
COURSE_JSON
,true,512,JSON_THROW_ON_ERROR);
function fe_stmt(PDO $p,string $sql,array $args=[]):PDOStatement{$s=$p->prepare($sql);$s->execute($args);return $s;}
function fe_questions(array $module):array{
 $out=[];
 foreach(array_slice($module['lessons'],0,3) as $i=>$lesson){
  $q=$lesson['question'];$opts=$q['options'];
  if($i){$opts=array_merge(array_slice($opts,3-$i),array_slice($opts,0,3-$i));}
  $out[]=['question'=>$q['question'],'options'=>$opts,'answer'=>$i];
 }
 return $out;
}
$counts=[0,0];foreach($data as $course){$counts[0]+=count($course['modules']);foreach($course['modules'] as $m){if(count($m['lessons'])!==$m['weeks']*3)throw new RuntimeException('Invalid module duration');$counts[1]+=count($m['lessons']);foreach($m['lessons'] as $l){if(strlen($l['body'])<500||mb_strlen($l['title'])>160||!str_starts_with($l['url'],'https://')||count(array_unique($l['question']['options']))!==3)throw new RuntimeException('Incomplete lesson');}}}
if($counts!==[17,72])throw new RuntimeException('Unexpected course totals');
echo "PASS curriculum: 17 modules, 72 lessons, 17 quizzes, two practical projects.\n";
if(in_array('--check',$argv,true))exit(0);
if(count($argv)!==3||$argv[2]!=='--backup-confirmed')throw new RuntimeException('Portal root and verified backup required');
$root=realpath($argv[1]);if(!$root||!is_file($root.'/app/bootstrap.php'))throw new RuntimeException('Missing portal root');
require $root.'/app/bootstrap.php';
$p=db();$p->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
if((int)$p->query("SELECT GET_LOCK('iworks_frontend_course_seed_v1',10)")->fetchColumn()!==1)throw new RuntimeException('Import lock unavailable');
try{
 $p->beginTransaction();
 foreach($data as $course){
  $cid=(int)fe_stmt($p,'SELECT id FROM academy_courses WHERE slug=? AND active=1 FOR UPDATE',[$course['slug']])->fetchColumn();
  if(!$cid)throw new RuntimeException('Active catalogue course missing: '.$course['slug']);
  $meta=fe_stmt($p,'SELECT description,published FROM academy_learning_courses WHERE course_id=? FOR UPDATE',[$cid])->fetch(PDO::FETCH_ASSOC);
  $existing=fe_stmt($p,'SELECT id,title,position,published FROM academy_modules WHERE course_id=? ORDER BY position,id',[$cid])->fetchAll(PDO::FETCH_ASSOC);
  if($existing){
   // Exact content comparison: a prior import is harmless, any edits block.
   if(!$meta||$meta['description']!==$course['description']||(int)$meta['published']!==1||count($existing)!==count($course['modules']))throw new RuntimeException('Existing content differs: '.$course['slug']);
   foreach($course['modules'] as $i=>$m){
    $row=$existing[$i];
    if($row['title']!==$m['title']||(int)$row['position']!==($i+1)*10||(int)$row['published']!==1)throw new RuntimeException('Existing module differs');
    $ls=fe_stmt($p,'SELECT title,body,material_url,position,published FROM academy_lessons WHERE module_id=? ORDER BY position,id',[$row['id']])->fetchAll(PDO::FETCH_ASSOC);
    if(count($ls)!==count($m['lessons']))throw new RuntimeException('Existing lesson count differs');
    foreach($m['lessons'] as $j=>$l)if($ls[$j]['title']!==$l['title']||$ls[$j]['body']!==$l['body']||$ls[$j]['material_url']!==$l['url']||(int)$ls[$j]['position']!==($j+1)*10||(int)$ls[$j]['published']!==1)throw new RuntimeException('Existing lesson differs');
   }
   echo "PASS already imported: ".$course['slug']."; no changes.\n";continue;
  }
  if($meta&&trim((string)$meta['description'])!==''&&$meta['description']!==$course['description'])throw new RuntimeException('Existing course description detected: '.$course['slug']);
  if($meta)fe_stmt($p,'UPDATE academy_learning_courses SET description=?,published=1,updated_at=NOW() WHERE course_id=?',[$course['description'],$cid]);
  else fe_stmt($p,'INSERT INTO academy_learning_courses(course_id,description,published,updated_at) VALUES(?,?,1,NOW())',[$cid,$course['description']]);
  $last=0;
  foreach($course['modules'] as $i=>$m){
   fe_stmt($p,'INSERT INTO academy_modules(course_id,title,position,published) VALUES(?,?,?,1)',[$cid,$m['title'],($i+1)*10]);$mid=(int)$p->lastInsertId();
   foreach($m['lessons'] as $j=>$l){
    fe_stmt($p,"INSERT INTO academy_lessons(module_id,title,body,video_url,material_url,position,published) VALUES(?,?,?,'',?,?,1)",[$mid,$l['title'],$l['body'],$l['url'],($j+1)*10]);$last=(int)$p->lastInsertId();
   }
   fe_stmt($p,'INSERT INTO academy_assessments(lesson_id,kind,title,instructions,questions_json,pass_percent,published,created_at,duration_minutes) VALUES(?,?,?,?,?,?,1,NOW(),0)',[$last,'quiz',$m['title'].' — knowledge check','Choose one answer per question. Review the practical work with your instructor.',json_encode(fe_questions($m),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),60]);
  }
  fe_stmt($p,'INSERT INTO academy_assessments(lesson_id,kind,title,instructions,questions_json,pass_percent,published,created_at,duration_minutes) VALUES(?,?,?,?,?,?,1,NOW(),0)',[$last,'assignment','Practical course project',$course['project'],'[]',70]);
  echo "STAGED ".$course['slug']."\n";
 }
 $p->commit();echo "SUCCESS: Front-End Web Development curriculum published. Existing enrollments and progress unchanged.\n";
}catch(Throwable $e){if($p->inTransaction())$p->rollBack();throw $e;}
finally{$p->query("SELECT RELEASE_LOCK('iworks_frontend_course_seed_v1')");}
