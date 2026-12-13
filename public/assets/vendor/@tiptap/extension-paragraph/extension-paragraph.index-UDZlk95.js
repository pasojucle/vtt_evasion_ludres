/**
 * Bundled by jsDelivr using Rollup v2.79.2 and Terser v5.39.0.
 * Original file: /npm/@tiptap/extension-paragraph@3.17.1/dist/index.js
 *
 * Do NOT use SRI with dynamically generated files! More information: https://www.jsdelivr.com/using-sri-with-dynamic-files
 */
import{Node as r,mergeAttributes as t}from"@tiptap/core";var e="&nbsp;",a=r.create({name:"paragraph",priority:1e3,addOptions:()=>({HTMLAttributes:{}}),group:"block",content:"inline*",parseHTML:()=>[{tag:"p"}],renderHTML({HTMLAttributes:r}){return["p",t(this.options.HTMLAttributes,r),0]},parseMarkdown:(r,t)=>{const a=r.tokens||[];if(1===a.length&&"image"===a[0].type)return t.parseChildren([a[0]]);const n=t.parseInline(a);return 1!==n.length||"text"!==n[0].type||n[0].text!==e&&" "!==n[0].text?t.createNode("paragraph",void 0,n):t.createNode("paragraph",void 0,[])},renderMarkdown:(r,t)=>{if(!r)return"";const a=Array.isArray(r.content)?r.content:[];return 0===a.length?e:t.renderChildren(a)},addCommands(){return{setParagraph:()=>({commands:r})=>r.setNode(this.name)}},addKeyboardShortcuts(){return{"Mod-Alt-0":()=>this.editor.commands.setParagraph()}}}),n=a;export{a as Paragraph,n as default};
