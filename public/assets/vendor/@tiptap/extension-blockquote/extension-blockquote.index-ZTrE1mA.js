/**
 * Bundled by jsDelivr using Rollup v2.79.2 and Terser v5.39.0.
 * Original file: /npm/@tiptap/extension-blockquote@3.17.1/dist/index.js
 *
 * Do NOT use SRI with dynamically generated files! More information: https://www.jsdelivr.com/using-sri-with-dynamic-files
 */
import{Node as t,mergeAttributes as e,wrappingInputRule as o}from"@tiptap/core";import{jsx as n}from"@tiptap/core/jsx-runtime";var r=/^\s*>\s$/,s=t.create({name:"blockquote",addOptions:()=>({HTMLAttributes:{}}),content:"block+",group:"block",defining:!0,parseHTML:()=>[{tag:"blockquote"}],renderHTML({HTMLAttributes:t}){return n("blockquote",{...e(this.options.HTMLAttributes,t),children:n("slot",{})})},parseMarkdown:(t,e)=>e.createNode("blockquote",void 0,e.parseChildren(t.tokens||[])),renderMarkdown:(t,e)=>{if(!t.content)return"";const o=[];return t.content.forEach((t=>{const n=e.renderChildren([t]).split("\n").map((t=>""===t.trim()?">":`> ${t}`));o.push(n.join("\n"))})),o.join("\n>\n")},addCommands(){return{setBlockquote:()=>({commands:t})=>t.wrapIn(this.name),toggleBlockquote:()=>({commands:t})=>t.toggleWrap(this.name),unsetBlockquote:()=>({commands:t})=>t.lift(this.name)}},addKeyboardShortcuts(){return{"Mod-Shift-b":()=>this.editor.commands.toggleBlockquote()}},addInputRules(){return[o({find:r,type:this.type})]}}),a=s;export{s as Blockquote,a as default,r as inputRegex};
