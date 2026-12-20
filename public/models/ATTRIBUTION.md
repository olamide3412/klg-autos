# 3D Model Attribution

## `sample-car.glb` & `sample-car-poster.webp`
- **Source:** KhronosGroup `glTF-Sample-Assets` — `Models/CarConcept`
  https://github.com/KhronosGroup/glTF-Sample-Assets/tree/main/Models/CarConcept
- **License:** CC BY 4.0 (Creative Commons Attribution 4.0 International)
- **Author / Credit:** Copyright 2024 Darmstadt Graphics Group GmbH (Eric Chadwick for model and textures), adapted from a CC0 base model by Unity Fan, published in Khronos `glTF-Sample-Assets`.
- **Optimization:** Compressed from 11.78 MB to 1.35 MB via `@gltf-transform/cli optimize --compress draco --texture-compress webp --texture-size 1024 --simplify false`, preserving all 3 `KHR_materials_variants` paint finishes (*Carmine Candy*, *Pearly Swirly*, *Torched Graphite*).
- **Usage:** Placeholder showcase 3D car model for the KLG Autos hero and `<model-viewer>` integration. Replace with real dealership `.glb` models via **Admin → Cars** or **Admin → Settings → Homepage**.

## Adding & Optimizing Real Models
1. Export or acquire vehicle models in binary glTF (`.glb`) format.
2. Compress models to stay well under **10 MB** (target 1–4 MB for fast loading):
   ```bash
   npx @gltf-transform/cli optimize input.glb output.glb --compress draco --texture-compress webp --texture-size 1024
   ```
3. Upload the `.glb` file when creating/editing a car in **Admin → Cars**, or place it in `public/models/` and reference `/models/your-file.glb`.
