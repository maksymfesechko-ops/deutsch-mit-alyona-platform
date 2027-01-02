// Builds public/local/nika/amd/build from amd/src, like "grunt amd" of Moodle, without the rest of Moodle's tools.
//   cd tools && npm ci && node build-js.js [folder of the plugin]
const {readFileSync, writeFileSync} = require('fs');
const path = require('path');
const babel = require('@babel/core');
const {minify} = require('terser');

const plugin = path.resolve(process.argv[2] || path.join(__dirname, '../public/local/nika'));

const build = async(name) => {
    const {code, map} = babel.transformSync(readFileSync(`${plugin}/amd/src/${name}.js`, 'utf8'), {
        plugins: [[require.resolve('@babel/plugin-transform-modules-amd'), {moduleId: `local_nika/${name}`}]],
        sourceMaps: true,
        filename: `${name}.js`,
        configFile: false,
    });
    const result = await minify({[`../src/${name}.js`]: code}, {sourceMap: {content: map, url: `${name}.min.js.map`}});
    writeFileSync(`${plugin}/amd/build/${name}.min.js`, result.code);
    writeFileSync(`${plugin}/amd/build/${name}.min.js.map`, result.map);
};

(async() => {
    for (const name of ['trainer', 'classroom', 'economy', 'sound', 'pronunciation', 'talk', 'desk', 'ticket']) {
        await build(name);
    }
})();
