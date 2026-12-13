/**
 * Bundled by jsDelivr using Rollup v2.79.2 and Terser v5.39.0.
 * Original file: /npm/@tiptap/extension-hard-break@3.17.1/dist/index.js
 *
 * Do NOT use SRI with dynamically generated files! More information: https://www.jsdelivr.com/using-sri-with-dynamic-files
 */
import{Node as e,mergeAttributes as r}from"@tiptap/core";var t=e.create({name:"hardBreak",markdownTokenName:"br",addOptions:()=>({keepMarks:!0,HTMLAttributes:{}}),inline:!0,group:"inline",selectable:!1,linebreakReplacement:!0,parseHTML:()=>[{tag:"br"}],renderHTML({HTMLAttributes:e}){return["br",r(this.options.HTMLAttributes,e)]},renderText:()=>"\n",renderMarkdown:()=>"  \n",parseMarkdown:()=>({type:"hardBreak"}),addCommands(){return{setHardBreak:()=>({commands:e,chain:r,state:t,editor:a})=>e.first([()=>e.exitCode(),()=>e.command((()=>{const{selection:e,storedMarks:n}=t;if(e.$from.parent.type.spec.isolating)return!1;const{keepMarks:s}=this.options,{splittableMarks:o}=a.extensionManager,i=n||e.$to.parentOffset&&e.$from.marks();return r().insertContent({type:this.name}).command((({tr:e,dispatch:r})=>{if(r&&i&&s){const r=i.filter((e=>o.includes(e.type.name)));e.ensureMarks(r)}return!0})).run()}))])}},addKeyboardShortcuts(){return{"Mod-Enter":()=>this.editor.commands.setHardBreak(),"Shift-Enter":()=>this.editor.commands.setHardBreak()}}}),a=t;export{t as HardBreak,a as default};
