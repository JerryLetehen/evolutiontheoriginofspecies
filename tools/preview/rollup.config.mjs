import typescript from '@rollup/plugin-typescript';

export default {
    input: 'tools/preview/main.ts',
    output: { file: 'tools/preview/preview.js', format: 'iife' },
    plugins: [typescript({
        tsconfig: false,
        compilerOptions: { target: 'ES2020', module: 'ES2022', moduleResolution: 'bundler', strict: true, lib: ['dom', 'esnext'] },
        include: ['bga-framework.d.ts', 'src/ts/**/*.d.ts', 'src/ts/**/*.ts', 'tools/preview/*.ts'],
        noEmitOnError: false,
    })],
    treeshake: false,
};
