/* The browser's own fetch() is used everywhere in this project.

   Axios used to be loaded here and published as window.axios, which set
   the "X-Requested-With: XMLHttpRequest" header on every request. That
   header is what Laravel's ajax() check looks at, so anything that
   wanted a JSON answer depended on it.

   Nothing read window.axios, and axios itself was about 15 KB of the
   script bundle on every public page. The scripts that need the header
   now set it on their own request, which is also clearer: the header
   travels with the call that depends on it instead of being applied to
   every request the page happens to make.
*/
