<template>
  <div class="flex h-screen w-full overflow-hidden bg-white">
    <!-- Left Sidebar: Controls -->
    <aside
      class="flex flex-col h-full border-r border-gray-200 bg-white shadow-xl transition-all duration-300 ease-in-out flex-shrink-0 overflow-hidden"
      :class="sidebarCollapsed ? 'w-[72px]' : 'w-[380px]'"
    >
      <!-- Sidebar Header -->
      <div class="flex-shrink-0 flex items-center justify-between gap-2 px-3 py-3 border-b border-gray-200 bg-gradient-to-r from-[#F68B1E] via-[#FF9A3C] to-[#FFB366]">
        <div class="flex items-center gap-2 min-w-0 flex-1" :class="sidebarCollapsed ? 'justify-center' : ''">
          <div class="p-1.5 bg-white/20 rounded-lg shrink-0">
            <Palette class="h-4 w-4 text-white" />
          </div>
          <h2 v-show="!sidebarCollapsed" class="text-sm font-bold text-white truncate">Banner Customizer</h2>
        </div>
        <button
          type="button"
          @click="sidebarCollapsed = !sidebarCollapsed"
          class="p-2 rounded-lg bg-white/20 hover:bg-white/30 text-white transition-colors shrink-0"
          :title="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
        >
          <PanelLeftClose v-if="!sidebarCollapsed" class="h-4 w-4" />
          <PanelLeft v-else class="h-4 w-4" />
        </button>
      </div>

      <!-- Scrollable Content Area -->
      <div
        ref="sidebarScrollRef"
        class="flex-1 overflow-y-auto p-4 space-y-4 custom-scrollbar min-h-0"
        style="scrollbar-width: thin; scrollbar-color: #cbd5e1 #f1f5f9;"
      >
      <template v-if="!sidebarCollapsed">
          <!-- Panel: Background (image or color) -->
          <div v-if="selectedPanel === 'background'" class="space-y-4">
          <div class="rounded-lg border border-orange-200 bg-white p-4 space-y-4 shadow-sm hover:shadow-md transition-all duration-200">
            <div class="flex items-center gap-2 pb-2 border-b border-gray-200">
              <div class="p-1.5 bg-gradient-to-br from-orange-100 to-orange-200 rounded-lg shadow-sm">
                <ImageIcon class="h-4 w-4 text-[#F68B1E]" />
              </div>
              <h3 class="text-sm font-bold text-gray-900">Background</h3>
            </div>
            <p class="text-xs text-gray-600">Use an image or a solid color. Text and buttons are optional.</p>

            <!-- Desktop: Image or Color -->
            <div class="space-y-3 p-4 bg-gradient-to-br from-gray-50 to-white rounded-xl border-2 border-gray-200 shadow-sm">
              <div class="flex items-center justify-between">
                <Label class="text-sm font-bold text-gray-900 flex items-center gap-2">
                  <span class="w-2 h-2 rounded-full bg-[#F68B1E]"></span>
                  Desktop
                </Label>
              </div>
              <div class="flex gap-2 p-1 bg-gray-100 rounded-lg">
                <button type="button" @click="backgroundTypeDesktop = 'image'" :class="['flex-1 py-2 rounded-md text-xs font-semibold', backgroundTypeDesktop === 'image' ? 'bg-white shadow text-[#F68B1E]' : 'text-gray-600']">Image</button>
                <button type="button" @click="backgroundTypeDesktop = 'color'" :class="['flex-1 py-2 rounded-md text-xs font-semibold', backgroundTypeDesktop === 'color' ? 'bg-white shadow text-[#F68B1E]' : 'text-gray-600']">Color</button>
              </div>
              <template v-if="backgroundTypeDesktop === 'image'">
                <div class="flex gap-2.5">
                  <label class="flex-1 cursor-pointer">
                    <input ref="fileInput" type="file" accept="image/*" @change="handleBackgroundImage" class="hidden" />
                    <div class="text-xs border-2 border-dashed border-gray-300 rounded-xl px-4 py-3 bg-white text-gray-700 hover:border-[#F68B1E] hover:bg-orange-50 text-center font-semibold">{{ backgroundImagePreview ? 'Change Image' : 'Choose File' }}</div>
                  </label>
                  <Button v-if="backgroundImagePreview" @click="removeBackgroundImage" variant="ghost" size="sm" class="h-auto px-3 py-3 text-red-600 hover:bg-red-50 border-2 border-red-200 rounded-xl"><Trash2 class="h-4 w-4" /></Button>
                </div>
                <div v-if="backgroundImagePreview" class="rounded-xl overflow-hidden border-2 border-gray-300"><img :src="backgroundImagePreview" alt="Desktop" class="w-full h-28 object-cover" /></div>
              </template>
              <template v-else>
                <div class="flex items-center gap-2.5">
                  <input type="color" v-model="config.background_color" class="w-12 h-10 rounded-lg border-2 border-gray-300 cursor-pointer" />
                  <Input type="text" v-model="config.background_color" placeholder="#F68B1E" class="flex-1 h-10 text-xs border-2 border-gray-300 rounded-lg" maxlength="7" />
                </div>
              </template>
            </div>

            <!-- Mobile: Image or Color -->
            <div class="space-y-3 p-4 bg-gradient-to-br from-gray-50 to-white rounded-xl border-2 border-gray-200 shadow-sm">
              <div class="flex items-center justify-between">
                <Label class="text-sm font-bold text-gray-900 flex items-center gap-2">
                  <span class="w-2 h-2 rounded-full bg-gray-400"></span>
                  Mobile (optional)
                </Label>
              </div>
              <div class="flex gap-2 p-1 bg-gray-100 rounded-lg">
                <button type="button" @click="backgroundTypeMobile = 'image'" :class="['flex-1 py-2 rounded-md text-xs font-semibold', backgroundTypeMobile === 'image' ? 'bg-white shadow text-[#F68B1E]' : 'text-gray-600']">Image</button>
                <button type="button" @click="backgroundTypeMobile = 'color'" :class="['flex-1 py-2 rounded-md text-xs font-semibold', backgroundTypeMobile === 'color' ? 'bg-white shadow text-[#F68B1E]' : 'text-gray-600']">Color</button>
              </div>
              <template v-if="backgroundTypeMobile === 'image'">
                <div class="flex gap-2.5">
                  <label class="flex-1 cursor-pointer">
                    <input ref="fileInputMobile" type="file" accept="image/*" @change="handleMobileBackgroundImage" class="hidden" />
                    <div class="text-xs border-2 border-dashed border-gray-300 rounded-xl px-4 py-3 bg-white text-gray-700 hover:border-[#F68B1E] hover:bg-orange-50 text-center font-semibold">{{ backgroundImagePreviewMobile ? 'Change Image' : 'Choose File' }}</div>
                  </label>
                  <Button v-if="backgroundImagePreviewMobile" @click="removeMobileBackgroundImage" variant="ghost" size="sm" class="h-auto px-3 py-3 text-red-600 hover:bg-red-50 border-2 border-red-200 rounded-xl"><Trash2 class="h-4 w-4" /></Button>
                </div>
                <div v-if="backgroundImagePreviewMobile" class="rounded-xl overflow-hidden border-2 border-gray-300 max-w-[160px]"><img :src="backgroundImagePreviewMobile" alt="Mobile" class="w-full h-24 object-cover" /></div>
              </template>
              <template v-else>
                <div class="flex items-center gap-2.5">
                  <input type="color" v-model="config.background_color_mobile" class="w-12 h-10 rounded-lg border-2 border-gray-300 cursor-pointer" />
                  <Input type="text" v-model="config.background_color_mobile" placeholder="#F68B1E" class="flex-1 h-10 text-xs border-2 border-gray-300 rounded-lg" maxlength="7" />
                </div>
              </template>
            </div>
          </div>

          <!-- Overlay: Desktop and Mobile independent -->
          <div class="rounded-lg border border-orange-200 bg-white p-4 space-y-3 shadow-sm">
            <div class="flex items-center gap-2 pb-2 border-b border-gray-200">
              <Layers class="h-4 w-4 text-[#F68B1E]" />
              <h3 class="text-sm font-bold text-gray-900">Overlay</h3>
            </div>
            <p class="text-[10px] text-gray-500">Desktop and mobile overlays are independent.</p>
            <!-- Desktop Overlay -->
            <div class="p-3 rounded-xl border-2 border-gray-200 bg-gray-50 space-y-3">
              <Label class="text-xs font-bold text-gray-800 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#F68B1E]"></span>
                Desktop Overlay
              </Label>
              <div class="flex items-center justify-between">
                <span class="text-xs text-gray-700">Enable</span>
                <input type="checkbox" v-model="config.overlay.desktop.enabled" class="w-5 h-5 rounded accent-[#F68B1E]" />
              </div>
              <template v-if="config.overlay.desktop.enabled">
                <div class="flex items-center gap-2.5">
                  <input type="color" v-model="config.overlay.desktop.color" class="w-10 h-8 rounded border border-gray-300 cursor-pointer" />
                  <Input type="text" v-model="config.overlay.desktop.color" class="flex-1 h-8 text-xs border border-gray-300 rounded" maxlength="7" />
                </div>
                <div>
                  <span class="text-xs text-gray-700">Opacity: {{ Math.round((config.overlay.desktop.opacity ?? 0.45) * 100) }}%</span>
                  <input type="range" v-model.number="config.overlay.desktop.opacity" min="0" max="1" step="0.05" class="w-full h-1.5 accent-[#F68B1E]" />
                </div>
              </template>
            </div>
            <!-- Mobile Overlay -->
            <div class="p-3 rounded-xl border-2 border-gray-200 bg-gray-50 space-y-3">
              <Label class="text-xs font-bold text-gray-800 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-gray-400"></span>
                Mobile Overlay
              </Label>
              <div class="flex items-center justify-between">
                <span class="text-xs text-gray-700">Enable</span>
                <input type="checkbox" v-model="config.overlay.mobile.enabled" class="w-5 h-5 rounded accent-[#F68B1E]" />
              </div>
              <template v-if="config.overlay.mobile.enabled">
                <div class="flex items-center gap-2.5">
                  <input type="color" v-model="config.overlay.mobile.color" class="w-10 h-8 rounded border border-gray-300 cursor-pointer" />
                  <Input type="text" v-model="config.overlay.mobile.color" class="flex-1 h-8 text-xs border border-gray-300 rounded" maxlength="7" />
                </div>
                <div>
                  <span class="text-xs text-gray-700">Opacity: {{ Math.round((config.overlay.mobile.opacity ?? 0.45) * 100) }}%</span>
                  <input type="range" v-model.number="config.overlay.mobile.opacity" min="0" max="1" step="0.05" class="w-full h-1.5 accent-[#F68B1E]" />
                </div>
              </template>
            </div>
          </div>
          </div>

          <!-- Panel: Text Settings (when a text element is selected from top nav) -->
          <div
            v-if="selectedPanel === 'text' && selectedTextElement"
            ref="textSettingsRef"
            class="rounded-xl border-2 border-[#F68B1E] bg-gradient-to-br from-orange-50 via-white to-orange-50 p-4 space-y-4 shadow-lg ring-1 ring-orange-200/50"
          >
            <div class="flex items-center justify-between pb-3 border-b border-orange-200">
              <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                <div class="p-1.5 bg-gradient-to-br from-[#F68B1E] to-[#E67A0D] rounded-lg shadow-sm">
                  <Settings class="h-3.5 w-3.5 text-white" />
                </div>
                Text Settings
              </h3>
              <Button
                @click="closeSettings"
                variant="ghost"
                size="sm"
                class="h-8 w-8 p-0 text-gray-600 hover:text-gray-800 hover:bg-white/70 rounded-lg"
              >
                <X class="h-4 w-4" />
              </Button>
            </div>

            <div class="space-y-4 text-xs">
              <!-- Text Content -->
              <div>
                <Label class="text-xs font-bold text-gray-800 mb-2 block">Text Content</Label>
                <Input
                  v-model="selectedTextElement.text"
                  placeholder="Enter text"
                  class="h-9 text-xs border-2 border-gray-300 bg-white rounded-lg focus:border-[#F68B1E] focus:ring-2 focus:ring-orange-200"
                />
              </div>

              <!-- Font Size -->
              <div>
                <Label class="text-xs font-bold text-gray-800 mb-2 block">
                  Font Size: <span class="text-[#F68B1E]">{{ selectedTextElement.fontSize }}px</span>
                </Label>
                <div class="flex items-center gap-3">
                  <input
                    type="range"
                    v-model.number="selectedTextElement.fontSize"
                    min="12"
                    max="120"
                    step="2"
                    class="flex-1 h-2 accent-[#F68B1E]"
                  />
                  <span class="text-xs font-bold w-14 text-right bg-white px-2 py-1 rounded-lg border border-gray-200">{{ selectedTextElement.fontSize }}px</span>
                </div>
              </div>

              <!-- Text Color -->
              <div>
                <Label class="text-xs font-bold text-gray-800 mb-2 block">Text Color</Label>
                <div class="flex items-center gap-2.5">
                  <input
                    type="color"
                    v-model="selectedTextElement.color"
                    class="w-12 h-10 rounded-lg border-2 border-gray-300 cursor-pointer"
                  />
                  <Input
                    type="text"
                    v-model="selectedTextElement.color"
                    placeholder="#FF0000"
                    class="flex-1 h-10 text-xs border-2 border-gray-300 bg-white rounded-lg focus:border-[#F68B1E] focus:ring-2 focus:ring-orange-200"
                    maxlength="7"
                  />
                </div>
              </div>

              <!-- Highlight / Background color -->
              <div>
                <Label class="text-xs font-bold text-gray-800 mb-2 block">Highlight (background) color</Label>
                <div class="flex items-center gap-2.5">
                  <input
                    type="color"
                    :value="selectedTextElement.highlightColor || '#ffff00'"
                    @input="selectedTextElement.highlightColor = $event.target.value || null"
                    class="w-12 h-10 rounded-lg border-2 border-gray-300 cursor-pointer"
                  />
                  <Input
                    type="text"
                    v-model="selectedTextElement.highlightColor"
                    placeholder="None (transparent)"
                    class="flex-1 h-10 text-xs border-2 border-gray-300 bg-white rounded-lg focus:border-[#F68B1E] focus:ring-2 focus:ring-orange-200"
                    maxlength="7"
                  />
                  <Button
                    v-if="selectedTextElement.highlightColor"
                    variant="ghost"
                    size="sm"
                    class="h-10 px-2 text-red-600 shrink-0"
                    @click="selectedTextElement.highlightColor = null"
                  >
                    Clear
                  </Button>
                </div>
                <p class="text-[10px] text-gray-500 mt-1">Optional. Colors the text background.</p>
              </div>

              <!-- Letter spacing -->
              <div>
                <Label class="text-xs font-bold text-gray-800 mb-2 block">
                  Letter spacing: <span class="text-[#F68B1E]">{{ selectedTextElement.letterSpacing ?? 0 }}px</span>
                </Label>
                <div class="flex items-center gap-3">
                  <input
                    type="range"
                    v-model.number="selectedTextElement.letterSpacing"
                    min="-2"
                    max="20"
                    step="1"
                    class="flex-1 h-2 accent-[#F68B1E]"
                  />
                  <span class="text-xs font-bold w-12 text-right bg-white px-2 py-1 rounded-lg border border-gray-200">{{ selectedTextElement.letterSpacing ?? 0 }}px</span>
                </div>
              </div>

              <!-- Font Family -->
              <div>
                <Label class="text-xs font-bold text-gray-800 mb-2 block">Font</Label>
                <div class="relative">
                  <Search class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-gray-400 pointer-events-none" />
                  <Input
                    v-model="fontSearchQuery"
                    placeholder="Search fonts..."
                    class="w-full h-9 pl-8 pr-3 text-xs border-2 border-gray-300 rounded-lg mb-2 bg-white"
                  />
                </div>
                <select
                  v-model="selectedTextElement.fontFamily"
                  class="w-full h-10 text-xs border-2 border-gray-300 rounded-lg px-3 bg-white text-gray-900 focus:ring-2 focus:ring-[#F68B1E] focus:border-[#F68B1E]"
                >
                  <option
                    v-for="f in filteredFonts"
                    :key="f.value"
                    :value="f.value"
                    :style="f.value !== 'inherit' ? { fontFamily: f.value } : undefined"
                  >
                    {{ f.name }}
                  </option>
                </select>
              </div>

              <!-- Font Weight -->
              <div>
                <Label class="text-xs font-bold text-gray-800 mb-2 block">Font Weight</Label>
                <select
                  v-model="selectedTextElement.fontWeight"
                  class="w-full h-10 text-xs border-2 border-gray-300 rounded-lg px-3 bg-white text-gray-900 focus:ring-2 focus:ring-[#F68B1E] focus:border-[#F68B1E] shadow-sm"
                >
                  <option value="300">Light (300)</option>
                  <option value="400">Normal (400)</option>
                  <option value="500">Medium (500)</option>
                  <option value="600">Semi Bold (600)</option>
                  <option value="700">Bold (700)</option>
                  <option value="800">Extra Bold (800)</option>
                  <option value="900">Black (900)</option>
                </select>
              </div>

              <!-- Font Style -->
              <div>
                <Label class="text-xs font-bold text-gray-800 mb-2 block">Font Style</Label>
                <select
                  v-model="selectedTextElement.fontStyle"
                  class="w-full h-10 text-xs border-2 border-gray-300 rounded-lg px-3 bg-white text-gray-900 focus:ring-2 focus:ring-[#F68B1E] focus:border-[#F68B1E] shadow-sm"
                >
                  <option value="normal">Normal</option>
                  <option value="italic">Italic</option>
                  <option value="oblique">Oblique</option>
                </select>
              </div>

              <!-- Animation -->
              <div>
                <Label class="text-xs font-bold text-gray-800 mb-2 block">Animation</Label>
                <select
                  v-model="selectedTextElement.animation"
                  class="w-full h-10 text-xs border-2 border-gray-300 rounded-lg px-3 bg-white text-gray-900 focus:ring-2 focus:ring-[#F68B1E] focus:border-[#F68B1E] shadow-sm"
                >
                  <option value="none">None</option>
                  <option value="fade-in">Fade In</option>
                  <option value="slide-up">Slide Up</option>
                  <option value="slide-down">Slide Down</option>
                  <option value="slide-left">Slide Left</option>
                  <option value="slide-right">Slide Right</option>
                  <option value="zoom-in">Zoom In</option>
                  <option value="zoom-out">Zoom Out</option>
                  <option value="bounce">Bounce</option>
                  <option value="pulse">Pulse</option>
                </select>
              </div>

              <!-- Animation Duration -->
              <div v-if="selectedTextElement.animation !== 'none'">
                <Label class="text-xs font-bold text-gray-800 mb-2 block">
                  Duration: <span class="text-[#F68B1E]">{{ selectedTextElement.animationDuration }}s</span>
                </Label>
                <div class="flex items-center gap-3">
                  <input
                    type="range"
                    v-model.number="selectedTextElement.animationDuration"
                    min="0.3"
                    max="3"
                    step="0.1"
                    class="flex-1 h-2 accent-[#F68B1E]"
                  />
                  <span class="text-xs text-gray-800 font-bold w-14 text-right bg-white px-2 py-1 rounded-lg border-2 border-gray-200 shadow-sm">{{ selectedTextElement.animationDuration }}s</span>
                </div>
              </div>
              <!-- Animation Delay -->
              <div v-if="selectedTextElement.animation !== 'none'">
                <Label class="text-xs font-bold text-gray-800 mb-2 block">
                  Delay: <span class="text-[#F68B1E]">{{ selectedTextElement.animationDelay ?? 0 }}s</span>
                </Label>
                <div class="flex items-center gap-3">
                  <input
                    type="range"
                    v-model.number="selectedTextElement.animationDelay"
                    min="0"
                    max="5"
                    step="0.1"
                    class="flex-1 h-2 accent-[#F68B1E]"
                  />
                  <span class="text-xs text-gray-800 font-bold w-14 text-right bg-white px-2 py-1 rounded-lg border-2 border-gray-200 shadow-sm">{{ selectedTextElement.animationDelay ?? 0 }}s</span>
                </div>
              </div>

              <!-- Rotation -->
              <div>
                <Label class="text-xs font-bold text-gray-800 mb-2 block">
                  Rotation: <span class="text-[#F68B1E]">{{ selectedTextElement.rotation ?? 0 }}°</span>
                </Label>
                <div class="flex items-center gap-3">
                  <input
                    type="range"
                    v-model.number="selectedTextElement.rotation"
                    min="-180"
                    max="180"
                    step="5"
                    class="flex-1 h-2 accent-[#F68B1E]"
                  />
                  <span class="text-xs font-bold w-14 text-right bg-white px-2 py-1 rounded-lg border border-gray-200">{{ selectedTextElement.rotation ?? 0 }}°</span>
                </div>
              </div>

              <!-- Z-Index -->
              <div>
                <Label class="text-xs font-bold text-gray-800 mb-2 block">Layer Order</Label>
                <Input
                  type="number"
                  v-model.number="selectedTextElement.zIndex"
                  min="1"
                  max="200"
                  class="h-10 text-xs border-2 border-gray-300 bg-white text-gray-900 rounded-lg focus:border-[#F68B1E] focus:ring-2 focus:ring-orange-200 shadow-sm"
                  placeholder="100"
                />
              </div>

              <Button
                @click="removeTextElement(selectedTextElement.id); selectPanel('background')"
                variant="ghost"
                size="sm"
                class="w-full mt-2 text-red-600 hover:bg-red-50 border-2 border-red-200 rounded-lg font-semibold"
              >
                <Trash2 class="h-4 w-4 mr-2 inline" />
                Remove this text
              </Button>
            </div>
          </div>

          <!-- Panel: Button Settings (when a button is selected from top nav or from canvas) -->
          <div
            v-if="selectedPanel === 'button' && selectedButton !== null"
            ref="buttonSettingsRef"
            class="rounded-xl border-2 border-[#F68B1E] bg-gradient-to-br from-orange-50 via-white to-orange-50 p-4 space-y-4 shadow-lg ring-1 ring-orange-200/50"
          >
            <div class="flex items-center justify-between pb-3 border-b border-orange-200">
              <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                <MousePointerClick class="h-3.5 w-3.5 text-[#F68B1E]" />
                Button {{ (selectedButtonIndex ?? 0) + 1 }} Settings
              </h3>
              <Button
                @click="selectPanel('background')"
                variant="ghost"
                size="sm"
                class="h-8 w-8 p-0 text-gray-600 hover:text-gray-800 rounded-lg"
              >
                <X class="h-4 w-4" />
              </Button>
            </div>
            <div class="space-y-4 text-xs">
              <div>
                <Label class="text-xs font-bold text-gray-800 mb-2 block">Button text</Label>
                <Input v-model="selectedButton.text" placeholder="Enter button text" class="h-10 text-xs border-2 border-gray-300 rounded-lg" />
              </div>
              <div>
                <Label class="text-xs font-bold text-gray-800 mb-2 block">Button size</Label>
                <select v-model="selectedButton.size" class="w-full h-10 text-xs border-2 border-gray-300 rounded-lg px-3 bg-white">
                  <option value="sm">Small</option>
                  <option value="md">Medium</option>
                  <option value="lg">Large</option>
                </select>
              </div>
              <div>
                <Label class="text-xs font-bold text-gray-800 mb-2 block">Text size: <span class="text-[#F68B1E]">{{ selectedButton.fontSize ?? 14 }}px</span></Label>
                <input type="range" v-model.number="selectedButton.fontSize" min="10" max="24" step="1" class="w-full h-2 accent-[#F68B1E]" />
              </div>
              <div>
                <Label class="text-xs font-bold text-gray-800 mb-2 block">Background Color</Label>
                <div class="flex items-center gap-2.5">
                  <input type="color" v-model="selectedButton.backgroundColor" class="w-12 h-10 rounded-lg border-2 border-gray-300 cursor-pointer" />
                  <Input type="text" v-model="selectedButton.backgroundColor" placeholder="#F68B1E" class="flex-1 h-10 text-xs border-2 border-gray-300 rounded-lg" maxlength="7" />
                </div>
              </div>
              <div>
                <Label class="text-xs font-bold text-gray-800 mb-2 block">Text Color</Label>
                <div class="flex items-center gap-2.5">
                  <input type="color" v-model="selectedButton.textColor" class="w-12 h-10 rounded-lg border-2 border-gray-300 cursor-pointer" />
                  <Input type="text" v-model="selectedButton.textColor" placeholder="#FFFFFF" class="flex-1 h-10 text-xs border-2 border-gray-300 rounded-lg" maxlength="7" />
                </div>
              </div>
              <div>
                <Label class="text-xs font-bold text-gray-800 mb-2 block">Font</Label>
                <div class="relative mb-2">
                  <Search class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-gray-400 pointer-events-none" />
                  <Input
                    v-model="fontSearchQuery"
                    placeholder="Search fonts..."
                    class="w-full h-9 pl-8 pr-3 text-xs border-2 border-gray-300 rounded-lg bg-white"
                  />
                </div>
                <select v-model="selectedButton.fontFamily" class="w-full h-10 text-xs border-2 border-gray-300 rounded-lg px-3 bg-white" :style="selectedButton.fontFamily && selectedButton.fontFamily !== 'inherit' ? { fontFamily: selectedButton.fontFamily } : {}">
                  <option v-for="f in filteredFonts" :key="f.value" :value="f.value" :style="f.value !== 'inherit' ? { fontFamily: f.value } : {}">{{ f.name }}</option>
                </select>
              </div>
              <div>
                <Label class="text-xs font-bold text-gray-800 mb-2 block">Rotation: <span class="text-[#F68B1E]">{{ selectedButton.rotation ?? 0 }}°</span></Label>
                <input type="range" v-model.number="selectedButton.rotation" min="-180" max="180" step="5" class="w-full h-2 accent-[#F68B1E]" />
              </div>
              <div>
                <Label class="text-xs font-bold text-gray-800 mb-2 block">Animation</Label>
                <select v-model="selectedButton.animation" class="w-full h-10 text-xs border-2 border-gray-300 rounded-lg px-3 bg-white">
                  <option value="none">None</option>
                  <option value="fade-in">Fade In</option>
                  <option value="slide-up">Slide Up</option>
                  <option value="slide-down">Slide Down</option>
                  <option value="slide-left">Slide Left</option>
                  <option value="slide-right">Slide Right</option>
                  <option value="zoom-in">Zoom In</option>
                  <option value="zoom-out">Zoom Out</option>
                  <option value="bounce">Bounce</option>
                  <option value="pulse">Pulse</option>
                </select>
              </div>
              <div v-if="selectedButton.animation !== 'none'" class="space-y-2">
                <Label class="text-xs font-bold text-gray-800 mb-2 block">Animation duration: <span class="text-[#F68B1E]">{{ selectedButton.animationDuration ?? 0.6 }}s</span></Label>
                <input type="range" v-model.number="selectedButton.animationDuration" min="0.3" max="3" step="0.1" class="w-full h-2 accent-[#F68B1E]" />
                <Label class="text-xs font-bold text-gray-800 mb-2 block">Animation delay: <span class="text-[#F68B1E]">{{ selectedButton.animationDelay ?? 0 }}s</span></Label>
                <input type="range" v-model.number="selectedButton.animationDelay" min="0" max="5" step="0.1" class="w-full h-2 accent-[#F68B1E]" />
              </div>
              <div>
                <Label class="text-xs font-bold text-gray-800 mb-2 block">Link</Label>
                <select v-model="selectedButton.linkType" class="w-full h-10 text-xs border-2 border-gray-300 rounded-lg px-3 bg-white">
                  <option value="product">Link to Product</option>
                  <option value="store">Link to Store</option>
                </select>
                <select v-if="selectedButton.linkType === 'product'" v-model="selectedButton.productId" class="w-full h-10 text-xs border-2 border-gray-300 rounded-lg px-3 bg-white mt-2">
                  <option value="">Select product</option>
                  <option v-for="product in products" :key="product.id" :value="product.id">{{ product.name }}</option>
                </select>
              </div>
              <Button
                @click="removeButtonByIndex(selectedButtonIndex); selectPanel('background')"
                variant="ghost"
                size="sm"
                class="w-full mt-2 text-red-600 hover:bg-red-50 border-2 border-red-200 rounded-lg font-semibold"
              >
                <Trash2 class="h-4 w-4 mr-2 inline" />
                Remove this button
              </Button>
            </div>
          </div>

          <!-- Legacy Buttons list (hidden when using top nav; keep for backward compat or remove) -->
          <div v-if="false" class="rounded-lg border border-orange-200 bg-white p-4 space-y-3 shadow-sm">
            <div class="flex items-center justify-between pb-2 border-b border-gray-200">
              <div class="flex items-center gap-2">
                <MousePointerClick class="h-4 w-4 text-[#F68B1E]" />
                <h3 class="text-sm font-bold text-gray-900">Buttons</h3>
                <span class="text-xs px-2 py-1 bg-gray-200 text-gray-700 rounded-lg font-bold shadow-sm">
                  {{ currentButtons.length }}/2
                </span>
                <span class="text-[10px] px-2 py-0.5 bg-gray-200 text-gray-600 rounded-full font-medium">
                  {{ previewMode === 'desktop' ? 'Desktop' : 'Mobile' }}
                </span>
              </div>
              <Button
                v-if="currentButtons.length < 2"
                @click="addButton"
                size="sm"
                class="h-9 px-4 text-xs bg-gradient-to-r from-[#F68B1E] to-[#E67A0D] hover:from-[#E67A0D] hover:to-[#D6690C] text-white shadow-md hover:shadow-lg transition-all rounded-lg font-semibold"
              >
                <Plus class="h-4 w-4 mr-1.5" />
                Add Button
              </Button>
            </div>
            
            <div class="space-y-3">
              <div
                v-for="(button, buttonIndex) in currentButtons"
                :key="buttonIndex"
                :ref="el => setButtonCardRef(el, buttonIndex)"
                class="p-4 rounded-xl border-2 space-y-3 transition-all group"
                :class="selectedButtonIndex === buttonIndex
                  ? 'border-[#F68B1E] bg-gradient-to-br from-orange-50 to-white ring-2 ring-orange-200/50 shadow-md'
                  : 'border-gray-200 bg-gradient-to-br from-gray-50 to-white hover:border-gray-300 hover:shadow-md'"
              >
                <div class="flex items-center justify-between">
                  <span class="text-xs font-bold text-gray-900 px-3 py-1 bg-white rounded-lg border border-gray-200">Button {{ buttonIndex + 1 }}</span>
                  <div class="flex items-center gap-1">
                    <Button
                      v-if="selectedButtonIndex === buttonIndex"
                      variant="ghost"
                      size="sm"
                      class="h-7 w-7 p-0 text-gray-500 hover:bg-orange-100 rounded-lg"
                      @click="closeButtonSelection"
                    >
                      <X class="h-3.5 w-3.5" />
                    </Button>
                    <Button
                      @click="removeButtonByIndex(buttonIndex)"
                      variant="ghost"
                      size="sm"
                      class="h-7 w-7 p-0 text-red-600 hover:text-red-700 hover:bg-red-50 opacity-0 group-hover:opacity-100 transition-opacity rounded-lg"
                    >
                      <Trash2 class="h-4 w-4" />
                    </Button>
                  </div>
                </div>
                <Input
                  v-model="button.text"
                  placeholder="Enter button text"
                  class="h-10 text-xs border-2 border-gray-300 bg-white rounded-lg focus:border-[#F68B1E] focus:ring-2 focus:ring-orange-200"
                />

                <!-- Button size -->
                <div>
                  <Label class="text-xs font-bold text-gray-800 mb-2 block">Button size</Label>
                  <select
                    v-model="button.size"
                    class="w-full h-10 text-xs border-2 border-gray-300 rounded-lg px-3 bg-white focus:ring-2 focus:ring-[#F68B1E] focus:border-[#F68B1E]"
                  >
                    <option value="sm">Small</option>
                    <option value="md">Medium</option>
                    <option value="lg">Large</option>
                  </select>
                </div>

                <!-- Button text size -->
                <div>
                  <Label class="text-xs font-bold text-gray-800 mb-2 block">
                    Text size: <span class="text-[#F68B1E]">{{ button.fontSize ?? 14 }}px</span>
                  </Label>
                  <div class="flex items-center gap-3">
                    <input
                      type="range"
                      v-model.number="button.fontSize"
                      min="10"
                      max="24"
                      step="1"
                      class="flex-1 h-2 accent-[#F68B1E]"
                    />
                    <span class="text-xs font-bold w-10 text-right bg-white px-2 py-1 rounded-lg border border-gray-200">{{ button.fontSize ?? 14 }}px</span>
                  </div>
                </div>
                
                <!-- Button Background Color -->
                <div>
                  <Label class="text-xs font-bold text-gray-800 mb-2 block">Background Color</Label>
                  <div class="flex items-center gap-2.5">
                    <input
                      type="color"
                      v-model="button.backgroundColor"
                      class="w-12 h-10 rounded-lg border-2 border-gray-300 cursor-pointer"
                    />
                    <Input
                      type="text"
                      v-model="button.backgroundColor"
                      placeholder="#F68B1E"
                      class="flex-1 h-10 text-xs border-2 border-gray-300 bg-white rounded-lg focus:border-[#F68B1E] focus:ring-2 focus:ring-orange-200"
                      maxlength="7"
                    />
                  </div>
                </div>

                <!-- Button Text Color -->
                <div>
                  <Label class="text-xs font-bold text-gray-800 mb-2 block">Text Color</Label>
                  <div class="flex items-center gap-2.5">
                    <input
                      type="color"
                      v-model="button.textColor"
                      class="w-12 h-10 rounded-lg border-2 border-gray-300 cursor-pointer"
                    />
                    <Input
                      type="text"
                      v-model="button.textColor"
                      placeholder="#FFFFFF"
                      class="flex-1 h-10 text-xs border-2 border-gray-300 bg-white rounded-lg focus:border-[#F68B1E] focus:ring-2 focus:ring-orange-200"
                      maxlength="7"
                    />
                  </div>
                </div>

                <!-- Button Font -->
                <div>
                  <Label class="text-xs font-bold text-gray-800 mb-2 block">Font</Label>
                  <select
                    v-model="button.fontFamily"
                    class="w-full h-10 text-xs border-2 border-gray-300 rounded-lg px-3 bg-white focus:ring-2 focus:ring-[#F68B1E] focus:border-[#F68B1E]"
                    :style="button.fontFamily && button.fontFamily !== 'inherit' ? { fontFamily: button.fontFamily } : {}"
                  >
                    <option
                      v-for="f in FONTS"
                      :key="f.value"
                      :value="f.value"
                      :style="f.value !== 'inherit' ? { fontFamily: f.value } : {}"
                    >
                      {{ f.name }}
                    </option>
                  </select>
                </div>

                <!-- Button Font Weight -->
                <div>
                  <Label class="text-xs font-bold text-gray-800 mb-2 block">Font Weight</Label>
                  <select
                    v-model="button.fontWeight"
                    class="w-full h-10 text-xs border-2 border-gray-300 rounded-lg px-3 bg-white text-gray-900 focus:ring-2 focus:ring-[#F68B1E] focus:border-[#F68B1E] shadow-sm"
                  >
                    <option value="400">Normal (400)</option>
                    <option value="500">Medium (500)</option>
                    <option value="600">Semi Bold (600)</option>
                    <option value="700">Bold (700)</option>
                    <option value="800">Extra Bold (800)</option>
                  </select>
                </div>

                <!-- Button Font Style -->
                <div>
                  <Label class="text-xs font-bold text-gray-800 mb-2 block">Font Style</Label>
                  <select
                    v-model="button.fontStyle"
                    class="w-full h-10 text-xs border-2 border-gray-300 rounded-lg px-3 bg-white text-gray-900 focus:ring-2 focus:ring-[#F68B1E] focus:border-[#F68B1E] shadow-sm"
                  >
                    <option value="normal">Normal</option>
                    <option value="italic">Italic</option>
                    <option value="oblique">Oblique</option>
                  </select>
                </div>

                <!-- Button Animation -->
                <div>
                  <Label class="text-xs font-bold text-gray-800 mb-2 block">Animation</Label>
                  <select
                    v-model="button.animation"
                    class="w-full h-10 text-xs border-2 border-gray-300 rounded-lg px-3 bg-white text-gray-900 focus:ring-2 focus:ring-[#F68B1E] focus:border-[#F68B1E] shadow-sm"
                  >
                    <option value="none">None</option>
                    <option value="fade-in">Fade In</option>
                    <option value="slide-up">Slide Up</option>
                    <option value="slide-down">Slide Down</option>
                    <option value="slide-left">Slide Left</option>
                    <option value="slide-right">Slide Right</option>
                    <option value="zoom-in">Zoom In</option>
                    <option value="zoom-out">Zoom Out</option>
                    <option value="bounce">Bounce</option>
                    <option value="pulse">Pulse</option>
                  </select>
                </div>

                <!-- Button Animation Duration -->
                <div v-if="button.animation && button.animation !== 'none'">
                  <Label class="text-xs font-bold text-gray-800 mb-2 block">
                    Animation Duration: <span class="text-[#F68B1E]">{{ button.animationDuration || 0.6 }}s</span>
                  </Label>
                  <div class="flex items-center gap-3">
                    <input
                      type="range"
                      v-model.number="button.animationDuration"
                      min="0.3"
                      max="3"
                      step="0.1"
                      class="flex-1 h-2 accent-[#F68B1E]"
                    />
                    <span class="text-xs text-gray-800 font-bold w-14 text-right bg-white px-2 py-1 rounded-lg border-2 border-gray-200 shadow-sm">{{ button.animationDuration || 0.6 }}s</span>
                  </div>
                </div>

                <select
                  v-model="button.linkType"
                  class="w-full h-10 text-xs border-2 border-gray-300 rounded-lg px-3 bg-white text-gray-900 focus:border-[#F68B1E] focus:ring-2 focus:ring-orange-200 shadow-sm"
                >
                  <option value="product">Link to Product</option>
                  <option value="store">Link to Store</option>
                </select>
                <select
                  v-if="button.linkType === 'product'"
                  v-model="button.productId"
                  class="w-full h-10 text-xs border-2 border-gray-300 rounded-lg px-3 bg-white text-gray-900 focus:border-[#F68B1E] focus:ring-2 focus:ring-orange-200 shadow-sm"
                >
                  <option value="">Select product</option>
                  <option
                    v-for="product in products"
                    :key="product.id"
                    :value="product.id"
                  >
                    {{ product.name }}
                  </option>
                </select>
              </div>
              <div v-if="currentButtons.length === 0" class="text-center py-10 text-gray-400 text-xs border-2 border-dashed border-gray-300 rounded-xl bg-gradient-to-br from-gray-50 to-white">
                <MousePointerClick class="h-12 w-12 mx-auto mb-3 opacity-30" />
                <p class="font-semibold text-gray-500">No {{ previewMode }} buttons yet</p>
                <p class="text-[10px] mt-1.5 text-gray-400">Add up to 2 buttons</p>
              </div>
            </div>
          </div>

      </template>
      </div>

      <!-- Save Button - Fixed at Bottom -->
      <div v-if="!sidebarCollapsed" class="flex-shrink-0 pt-3 pb-3 px-4 bg-gradient-to-t from-white via-white to-transparent border-t border-gray-200 shadow-sm">
        <Button
          @click="saveConfiguration"
          :disabled="!canSave || saving"
          class="w-full h-11 bg-gradient-to-r from-[#F68B1E] via-[#FF9A3C] to-[#FFB366] hover:from-[#E67A0D] hover:via-[#F68B1E] hover:to-[#FF9A3C] text-white font-semibold text-sm shadow-md hover:shadow-lg transition-all disabled:opacity-50 disabled:cursor-not-allowed rounded-lg"
        >
          <Save class="h-5 w-5 mr-2" />
          {{ saving ? 'Saving...' : 'Save Configuration' }}
        </Button>
        <p v-if="!canSave" class="text-xs text-red-600 mt-3 text-center flex flex-col items-center justify-center gap-1 font-semibold bg-red-50 px-3 py-2 rounded-lg border border-red-200">
          <AlertCircle class="h-4 w-4" />
          <span v-if="!backgroundImageFile && !(backgroundTypeDesktop === 'color' && config.background_color)">Set desktop background: upload an image or choose a color</span>
          <span v-else-if="dimensions.mobile?.minWidth && !backgroundImageFileMobile && !(backgroundTypeMobile === 'color' && config.background_color_mobile)">Set mobile background: upload an image or choose a color</span>
        </p>
      </div>
    </aside>

    <!-- Main Area: Live Preview (single-line toolbar + exact canvas with zoom) -->
    <div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-100">
      <!-- Single-line toolbar: dimensions | Desktop/Mobile | Zoom only (element tabs moved to bottom) -->
      <div class="flex items-center gap-3 px-3 py-2 border-b border-slate-200 bg-white shadow-sm flex-shrink-0">
        <span class="text-xs font-semibold text-slate-700 shrink-0">Live Preview</span>
        <span class="text-[11px] text-slate-500 shrink-0">
          D: {{ dimensions.desktop?.maxWidth ?? dimensions.desktop?.minWidth }}×{{ dimensions.desktop?.maxHeight ?? dimensions.desktop?.minHeight }}
          <span class="text-slate-300 mx-1">|</span>
          M: {{ dimensions.mobile?.maxWidth ?? dimensions.mobile?.minWidth }}×{{ dimensions.mobile?.maxHeight ?? dimensions.mobile?.minHeight }}
        </span>
        <div class="flex items-center rounded-lg border border-slate-200 bg-slate-50 p-0.5 shrink-0">
          <button
            @click="previewMode = 'desktop'"
            :class="['px-2.5 py-1 rounded text-[11px] font-semibold transition-all', previewMode === 'desktop' ? 'bg-[#F68B1E] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-200']"
          >Desktop</button>
          <button
            @click="previewMode = 'mobile'"
            :class="['px-2.5 py-1 rounded text-[11px] font-semibold transition-all', previewMode === 'mobile' ? 'bg-[#F68B1E] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-200']"
          >Mobile</button>
        </div>
        <div class="flex items-center rounded-lg border border-slate-200 bg-slate-50 p-0.5 shrink-0">
          <button type="button" @click="zoomPreviewOut" :disabled="previewZoom <= PREVIEW_ZOOM_MIN" class="p-1.5 rounded text-slate-600 hover:bg-white disabled:opacity-40 disabled:cursor-not-allowed" title="Zoom out"><ZoomOut class="h-3.5 w-3.5" /></button>
          <button type="button" @click="resetPreviewZoom" :class="['min-w-[2.5rem] px-1.5 py-1 rounded text-[11px] font-semibold text-slate-700 hover:bg-white', previewZoom === 100 ? 'bg-white shadow-sm' : '']" title="Reset zoom">{{ previewZoom }}%</button>
          <button type="button" @click="zoomPreviewIn" :disabled="previewZoom >= PREVIEW_ZOOM_MAX" class="p-1.5 rounded text-slate-600 hover:bg-white disabled:opacity-40 disabled:cursor-not-allowed" title="Zoom in"><ZoomIn class="h-3.5 w-3.5" /></button>
        </div>
      </div>

      <!-- Exact canvas preview area: scrollable when zoomed -->
      <div class="flex-1 overflow-auto min-h-0 flex flex-col">
        <div class="flex-1 overflow-auto flex items-start justify-center p-4 bg-slate-200/60 min-h-0">
        <div class="inline-block overflow-hidden rounded-lg shadow-xl border-2 border-slate-300/80" :style="{ width: previewScaledWidth + 'px', height: previewScaledHeight + 'px' }">
          <div class="origin-top-left" :style="{ width: previewBaseWidth + 'px', height: previewBaseHeight + 'px', transform: `scale(${previewZoom / 100})`, transformOrigin: '0 0' }">
            <BannerPreview
              :config="config"
              :background-image-url="backgroundImagePreview"
              :background-image-url-mobile="backgroundImagePreviewMobile"
              :background-color="config.background_color"
              :background-color-mobile="config.background_color_mobile"
              :background-type-desktop="backgroundTypeDesktop"
              :background-type-mobile="backgroundTypeMobile"
              :products="products"
              :selected-text-id="selectedTextId"
              :selected-button-index="selectedButtonIndex"
              :preview-mode="previewMode"
              :dimensions="dimensions"
              @update-text-position="updateTextPosition"
              @select-text="selectTextElement"
              @select-button="selectButton"
              @update-button-position="updateButtonPosition"
              @update-text-rotation="updateTextRotation"
              @update-button-rotation="updateButtonRotation"
              @update-preview-mode="(mode) => previewMode = mode"
            />
          </div>
        </div>
        </div>
        <!-- Bottom bar: element creator buttons (do not scroll off) -->
        <div class="flex-shrink-0 flex items-center gap-1.5 px-3 py-2 border-t border-slate-200 bg-white overflow-x-auto custom-scrollbar">
          <span class="text-[11px] font-semibold text-slate-500 shrink-0 mr-1">Elements:</span>
          <button type="button" @click="selectPanel('background')" :class="['flex items-center gap-1 px-2.5 py-1.5 rounded text-[11px] font-semibold whitespace-nowrap shrink-0', selectedPanel === 'background' ? 'bg-[#F68B1E] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200']"><ImageIcon class="h-3 w-3" /> Bg</button>
          <template v-for="(textEl, index) in currentTextElements" :key="`nav-text-${textEl.id}`">
            <button type="button" @click="selectPanel('text', textEl.id)" :class="['flex items-center gap-1 px-2.5 py-1.5 rounded text-[11px] font-semibold whitespace-nowrap shrink-0', selectedPanel === 'text' && selectedTextId === textEl.id ? 'bg-[#F68B1E] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200']"><Type class="h-3 w-3" /> {{ textEl.text ? (textEl.text.length > 8 ? textEl.text.slice(0, 8) + '…' : textEl.text) : `T${index + 1}` }}</button>
          </template>
          <button v-if="currentTextElements.length < 8" type="button" @click="onAddTextFromNav" class="flex items-center gap-1 px-2.5 py-1.5 rounded text-[11px] font-semibold text-[#F68B1E] bg-orange-50 hover:bg-orange-100 border border-dashed border-orange-300 shrink-0"><Plus class="h-3 w-3" /> Add Text</button>
          <template v-for="(btn, index) in currentButtons" :key="`nav-btn-${index}`">
            <button type="button" @click="selectPanel('button', index)" :class="['flex items-center gap-1 px-2.5 py-1.5 rounded text-[11px] font-semibold whitespace-nowrap shrink-0', selectedPanel === 'button' && selectedButtonIndex === index ? 'bg-[#F68B1E] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200']"><MousePointerClick class="h-3 w-3" /> {{ btn.text ? (btn.text.length > 6 ? btn.text.slice(0, 6) + '…' : btn.text) : `B${index + 1}` }}</button>
          </template>
          <button v-if="currentButtons.length < 2" type="button" @click="onAddButtonFromNav" class="flex items-center gap-1 px-2.5 py-1.5 rounded text-[11px] font-semibold text-[#F68B1E] bg-orange-50 hover:bg-orange-100 border border-dashed border-orange-300 shrink-0"><Plus class="h-3 w-3" /> Add Btn</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, nextTick, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import Card from '@/components/ui/card.vue'
import CardHeader from '@/components/ui/card-header.vue'
import CardTitle from '@/components/ui/card-title.vue'
import CardDescription from '@/components/ui/card-description.vue'
import CardContent from '@/components/ui/card-content.vue'
import Button from '@/components/ui/button.vue'
import Input from '@/components/ui/input.vue'
import Label from '@/components/ui/label.vue'
import BannerPreview from './BannerPreview.vue'
import {
  Image as ImageIcon, Plus, Trash2, Type, Move, Maximize2, Palette, Bold, Zap, Clock,
  Layers, Eye, MousePointerClick, Save, AlertCircle, Settings, X, PanelLeftClose, PanelLeft,
  ZoomIn, ZoomOut, Search
} from 'lucide-vue-next'
import { FONTS, getGoogleFontsUrlForFontValues } from '@/lib/bannerFonts'

const props = defineProps({
  products: { type: Array, default: () => [] },
  existingConfig: { type: Object, default: null },
  dimensions: { 
    type: Object, 
    default: () => ({
      desktop: { minWidth: 800, maxWidth: 1200, minHeight: 350, maxHeight: 550 },
      mobile: { minWidth: 360, maxWidth: 540, minHeight: 240, maxHeight: 360 },
      bannerId: null,
      slotCode: null,
    })
  },
  saveUrl: { type: String, default: '' },
  redirectUrl: { type: String, default: '' },
})

const previewMode = ref('desktop')

// Live preview zoom (50–200%)
const PREVIEW_ZOOM_MIN = 50
const PREVIEW_ZOOM_MAX = 200
const PREVIEW_ZOOM_STEP = 25
const previewZoom = ref(100)

const previewBaseWidth = computed(() =>
  previewMode.value === 'desktop'
    ? (props.dimensions.desktop?.maxWidth ?? props.dimensions.desktop?.minWidth ?? 1200)
    : (props.dimensions.mobile?.maxWidth ?? props.dimensions.mobile?.minWidth ?? 540)
)
const previewBaseHeight = computed(() =>
  previewMode.value === 'desktop'
    ? (props.dimensions.desktop?.maxHeight ?? props.dimensions.desktop?.minHeight ?? 550)
    : (props.dimensions.mobile?.maxHeight ?? props.dimensions.mobile?.minHeight ?? 360)
)
const previewScaledWidth = computed(() => Math.round(previewBaseWidth.value * (previewZoom.value / 100)))
const previewScaledHeight = computed(() => Math.round(previewBaseHeight.value * (previewZoom.value / 100)))

function zoomPreviewIn() {
  previewZoom.value = Math.min(PREVIEW_ZOOM_MAX, previewZoom.value + PREVIEW_ZOOM_STEP)
}
function zoomPreviewOut() {
  previewZoom.value = Math.max(PREVIEW_ZOOM_MIN, previewZoom.value - PREVIEW_ZOOM_STEP)
}
function resetPreviewZoom() {
  previewZoom.value = 100
}

// Font search (shared for text and button font dropdowns)
const fontSearchQuery = ref('')
const filteredFonts = computed(() => {
  const q = (fontSearchQuery.value || '').trim().toLowerCase()
  if (!q) return FONTS
  return FONTS.filter(f => f.name.toLowerCase().includes(q))
})

// Initialize config with reactive ref - completely blank when no existingConfig
const config = ref({
  textElements: props.existingConfig?.textElements ? [...props.existingConfig.textElements] : [],
  overlay: (() => {
    const o = props.existingConfig?.overlay
    const def = { enabled: false, color: '#000000', opacity: 0.45 }
    if (o?.desktop && o?.mobile) return { desktop: { ...def, ...o.desktop }, mobile: { ...def, ...o.mobile } }
    if (o) return { desktop: { ...def, ...o }, mobile: { ...def, ...o } }
    return { desktop: { ...def }, mobile: { ...def } }
  })(),
  buttons: props.existingConfig?.buttons
    ? props.existingConfig.buttons.map(b => ({ ...b, size: b.size || 'md', fontSize: b.fontSize ?? 14 }))
    : [],
  background_image: props.existingConfig?.background_image || null,
  background_image_mobile: props.existingConfig?.background_image_mobile || null,
  background_color: props.existingConfig?.background_color || '#F68B1E',
  background_color_mobile: props.existingConfig?.background_color_mobile || '#F68B1E',
})

// Computed properties to filter elements by preview mode
const currentTextElements = computed(() => {
  return config.value.textElements.filter(el => !el.mode || el.mode === previewMode.value)
})

const currentButtons = computed(() => {
  return config.value.buttons.filter(btn => !btn.mode || btn.mode === previewMode.value)
})

const backgroundImagePreview = ref(
  props.existingConfig?.background_image 
    ? `/storage/${props.existingConfig.background_image}` 
    : null
)
const backgroundImagePreviewMobile = ref(
  props.existingConfig?.background_image_mobile 
    ? `/storage/${props.existingConfig.background_image_mobile}` 
    : null
)

// Ensure everything is blank when existingConfig is null
if (!props.existingConfig) {
  config.value.textElements = []
  config.value.buttons = []
  config.value.background_image = null
  config.value.background_image_mobile = null
  backgroundImagePreview.value = null
  backgroundImagePreviewMobile.value = null
}
const backgroundImageFile = ref(null)
const backgroundImageFileMobile = ref(null)
const backgroundTypeDesktop = ref(props.existingConfig?.background_color ? 'color' : 'image')
const backgroundTypeMobile = ref(props.existingConfig?.background_color_mobile ? 'color' : 'image')
const saving = ref(false)
const fileInput = ref(null)
const fileInputMobile = ref(null)
const selectedTextId = ref(null)
const selectedButtonIndex = ref(null)
const selectedPanel = ref('background') // 'background' | 'text' | 'button'
const sidebarCollapsed = ref(false)
const sidebarScrollRef = ref(null)
const textSettingsRef = ref(null)
const buttonSettingsRef = ref(null)
const buttonCardRefs = ref({})
// Start from 1 so first element has id 1
let textElementIdCounter = ref(1)

function setButtonCardRef(el, index) {
  if (el) buttonCardRefs.value[index] = el
  else delete buttonCardRefs.value[index]
}

function scrollToTextSettings() {
  nextTick(() => {
    if (!textSettingsRef.value || !sidebarScrollRef.value) return
    const el = textSettingsRef.value?.$el ?? textSettingsRef.value
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'nearest' })
  })
}

function scrollToButtonCard(index) {
  nextTick(() => {
    // Prefer the single Button Settings panel (when a button is selected from nav or canvas)
    const panelEl = buttonSettingsRef.value?.$el ?? buttonSettingsRef.value
    if (panelEl) {
      panelEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' })
      return
    }
    const ref = buttonCardRefs.value[index]
    if (!ref || !sidebarScrollRef.value) return
    const el = ref?.$el ?? ref
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'nearest' })
  })
}

onMounted(() => {
  const allGoogleValues = FONTS.filter(f => f.google).map(f => f.value)
  const url = getGoogleFontsUrlForFontValues(allGoogleValues)
  if (!url) return
  const link = document.createElement('link')
  link.rel = 'stylesheet'
  link.href = url
  document.head.appendChild(link)
})

// Initialize ID counter based on existing elements
if (config.value.textElements.length > 0) {
  const maxId = Math.max(...config.value.textElements.map(el => Number(el.id) || 0), 0)
  textElementIdCounter.value = maxId + 1
}

const canSave = computed(() => {
  // Desktop: either image OR background color is required
  const hasDesktopImage = !!backgroundImageFile.value
  const hasDesktopColor = backgroundTypeDesktop.value === 'color' && !!config.value.background_color
  const hasDesktopBackground = hasDesktopImage || hasDesktopColor

  // Mobile: optional; if required by slot, need image or color
  const dims = props.dimensions
  const mobileRequired = dims.mobile && dims.mobile.minWidth
  const hasMobileImage = !!backgroundImageFileMobile.value
  const hasMobileColor = backgroundTypeMobile.value === 'color' && !!config.value.background_color_mobile
  const hasMobileBackground = !mobileRequired || hasMobileImage || hasMobileColor

  // Text and buttons are optional
  return hasDesktopBackground && hasMobileBackground
})

watch(() => previewMode.value, () => {
  if (selectedTextId.value !== null) {
    const element = config.value.textElements.find(el => el.id === selectedTextId.value)
    if (element && element.mode && element.mode !== previewMode.value) {
      selectedTextId.value = null
    }
  }
  selectedButtonIndex.value = null
})

// Computed property for selected text element - only show if matches current mode
const selectedTextElement = computed(() => {
  if (selectedTextId.value == null) return null
  const element = config.value.textElements.find(el => el.id === selectedTextId.value)
  // Only return element if it matches current preview mode
  if (element && (!element.mode || element.mode === previewMode.value)) {
    return element
  }
  return null
})

// Selected button (for sidebar panel when selectedPanel === 'button')
const selectedButton = computed(() => {
  if (selectedButtonIndex.value == null) return null
  const btns = config.value.buttons.filter(btn => !btn.mode || btn.mode === previewMode.value)
  const btn = btns[selectedButtonIndex.value]
  return btn || null
})

// Watch for existing config changes
watch(() => props.existingConfig, (newConfig) => {
  if (newConfig) {
    // Load existing config
    if (newConfig.background_image) {
      backgroundImagePreview.value = `/storage/${newConfig.background_image}`
      backgroundTypeDesktop.value = 'image'
    } else {
      backgroundImagePreview.value = null
      if (newConfig.background_color) backgroundTypeDesktop.value = 'color'
    }
    if (newConfig.background_image_mobile) {
      backgroundImagePreviewMobile.value = `/storage/${newConfig.background_image_mobile}`
      backgroundTypeMobile.value = 'image'
    } else {
      backgroundImagePreviewMobile.value = null
      if (newConfig.background_color_mobile) backgroundTypeMobile.value = 'color'
    }
    if (newConfig.textElements && Array.isArray(newConfig.textElements)) {
      config.value.textElements = [...newConfig.textElements]
      const maxId = Math.max(...newConfig.textElements.map(el => Number(el.id) || 0), 0)
      textElementIdCounter.value = maxId + 1
    } else {
      config.value.textElements = []
    }
    if (newConfig.buttons && Array.isArray(newConfig.buttons)) {
      config.value.buttons = newConfig.buttons.map(b => ({ ...b, size: b.size || 'md', fontSize: b.fontSize ?? 14 }))
    } else {
      config.value.buttons = []
    }
    if (newConfig.overlay) {
      const o = newConfig.overlay
      const def = { enabled: false, color: '#000000', opacity: 0.45 }
      if (o.desktop && o.mobile) {
        config.value.overlay = { desktop: { ...def, ...o.desktop }, mobile: { ...def, ...o.mobile } }
      } else {
        config.value.overlay = { desktop: { ...def, ...o }, mobile: { ...def, ...o } }
      }
    }
    if (newConfig.background_color) config.value.background_color = newConfig.background_color
    if (newConfig.background_color_mobile) config.value.background_color_mobile = newConfig.background_color_mobile
  } else {
    // Reset to blank state when existingConfig is null
    config.value.textElements = []
    config.value.buttons = []
    config.value.background_image = null
    config.value.background_image_mobile = null
    backgroundImagePreview.value = null
    backgroundImagePreviewMobile.value = null
    backgroundImageFile.value = null
    backgroundImageFileMobile.value = null
    selectedTextId.value = null
    textElementIdCounter.value = 1
  }
}, { immediate: true })

const addTextElement = () => {
  const newId = textElementIdCounter.value++
  const newElement = {
    id: newId,
    text: 'New Text',
    fontSize: 32,
    color: '#FF0000',
    fontWeight: '700',
    fontFamily: 'inherit',
    fontStyle: 'normal',
    textAlign: 'left',
    letterSpacing: 0,
    highlightColor: null,
    animation: 'none',
    animationDuration: 0.6,
    animationDelay: 0,
    x: 50,
    y: 50,
    zIndex: 100,
    rotation: 0,
    mode: previewMode.value,
  }
  config.value.textElements = [...config.value.textElements, newElement]
  selectedTextId.value = newId
  selectedButtonIndex.value = null
  scrollToTextSettings()
  return newId
}

function onAddTextFromNav() {
  const id = addTextElement()
  selectPanel('text', id)
}

function onAddButtonFromNav() {
  addButton()
  const idx = config.value.buttons.filter(btn => !btn.mode || btn.mode === previewMode.value).length - 1
  selectPanel('button', idx >= 0 ? idx : null)
}

const removeTextElement = (elementId) => {
  // Find the element and verify it matches current preview mode
  const element = config.value.textElements.find(el => el.id === elementId)
  if (element) {
    // Only remove if element matches current preview mode (or has no mode set)
    // This ensures desktop and mobile elements don't interfere with each other
    if (!element.mode || element.mode === previewMode.value) {
      const removedId = element.id
      // Remove only the element that matches the current mode
      config.value.textElements = config.value.textElements.filter(el => {
        // Keep all elements that are not being removed
        if (el.id !== elementId) return true
        // If this is the element being removed, only remove it if it matches current mode
        // Keep it if it has a different mode (desktop vs mobile separation)
        return el.mode && el.mode !== previewMode.value
      })
      if (selectedTextId.value === removedId) {
        selectedTextId.value = null
      }
    }
  }
}

function selectPanel(panel, idOrIndex) {
  selectedPanel.value = panel
  if (panel === 'text') {
    selectedTextId.value = idOrIndex ?? null
    selectedButtonIndex.value = null
    if (idOrIndex != null) scrollToTextSettings()
  } else if (panel === 'button') {
    selectedButtonIndex.value = idOrIndex ?? null
    selectedTextId.value = null
    if (idOrIndex != null) scrollToButtonCard(idOrIndex)
  } else {
    selectedTextId.value = null
    selectedButtonIndex.value = null
  }
}

const selectTextElement = (elementId) => {
  const element = config.value.textElements.find(el => el.id === elementId)
  if (element && (!element.mode || element.mode === previewMode.value)) {
    selectPanel('text', elementId)
  } else {
    selectedTextId.value = null
  }
}

const selectButton = (buttonIndex) => {
  const btns = config.value.buttons.filter(btn => !btn.mode || btn.mode === previewMode.value)
  if (buttonIndex >= 0 && buttonIndex < btns.length) {
    selectPanel('button', buttonIndex)
  } else {
    selectedButtonIndex.value = null
  }
}

const closeSettings = () => {
  selectedTextId.value = null
  selectPanel('background')
}

const closeButtonSelection = () => {
  selectedButtonIndex.value = null
  selectPanel('background')
}

const updateTextPosition = (elementId, x, y) => {
  // Only update elements that match current preview mode
  const element = config.value.textElements.find(el => el.id === elementId && (!el.mode || el.mode === previewMode.value))
  if (element) {
    element.x = x
    element.y = y
  }
}

const validateImageDimensions = (file, minWidth, maxWidth, minHeight, maxHeight, mode) => {
  return new Promise((resolve, reject) => {
    // Use window.Image to ensure we're using the global Image constructor
    // (not the imported ImageIcon component from lucide-vue-next)
    const img = new window.Image()
    const reader = new FileReader()
    
    reader.onload = (e) => {
      img.onload = () => {
        const width = img.naturalWidth
        const height = img.naturalHeight
        
        if (width < minWidth || width > maxWidth || height < minHeight || height > maxHeight) {
          reject({
            message: `Invalid ${mode} image dimensions. Required: ${minWidth}-${maxWidth} × ${minHeight}-${maxHeight}px. Your image: ${width} × ${height}px.`,
            width,
            height
          })
        } else {
          resolve(e.target.result)
        }
      }
      img.onerror = () => {
        reject({ message: 'Error loading image. Please try again.' })
      }
      img.src = e.target.result
    }
    
    reader.onerror = () => {
      reject({ message: 'Error reading image file.' })
    }
    
    reader.readAsDataURL(file)
  })
}

// Get dimensions based on current preview mode
const getCurrentDimensions = (mode) => {
  if (mode === 'mobile') {
    return props.dimensions.mobile
  }
  return props.dimensions.desktop
}

// Desktop image handler - completely independent from mobile
// Uploading desktop image does NOT affect mobile image
const handleBackgroundImage = async (event) => {
  const file = event.target.files?.[0]
  if (file) {
    if (!file.type.startsWith('image/')) {
      alert('Please select a valid image file')
      if (fileInput.value) fileInput.value.value = ''
      return
    }
    if (file.size > 5 * 1024 * 1024) {
      alert('Image size must be less than 5MB')
      if (fileInput.value) fileInput.value.value = ''
      return
    }
    
    try {
      // Validate dimensions using desktop dimensions only
      const dims = getCurrentDimensions('desktop')
      const imageDataUrl = await validateImageDimensions(file, dims.minWidth, dims.maxWidth, dims.minHeight, dims.maxHeight, 'desktop')
      // Only update desktop image - mobile image remains untouched
      backgroundImageFile.value = file
      backgroundImagePreview.value = imageDataUrl
    } catch (error) {
      alert(error.message || 'Invalid image dimensions')
      // Only clear desktop image on error - mobile image remains untouched
      backgroundImageFile.value = null
      backgroundImagePreview.value = null
      if (fileInput.value) fileInput.value.value = ''
    }
  }
}

// Remove desktop image only - does NOT affect mobile image
const removeBackgroundImage = () => {
  backgroundImagePreview.value = null
  backgroundImageFile.value = null
  config.value.background_image = null
  if (fileInput.value) fileInput.value.value = ''
  // Mobile image remains untouched
}

// Mobile image handler - completely independent from desktop
// Uploading mobile image does NOT affect desktop image
const handleMobileBackgroundImage = async (event) => {
  const file = event.target.files?.[0]
  if (file) {
    if (!file.type.startsWith('image/')) {
      alert('Please select a valid image file')
      if (fileInputMobile.value) fileInputMobile.value.value = ''
      return
    }
    if (file.size > 5 * 1024 * 1024) {
      alert('Image size must be less than 5MB')
      if (fileInputMobile.value) fileInputMobile.value.value = ''
      return
    }
    
    try {
      // Validate dimensions using mobile dimensions only
      const dims = getCurrentDimensions('mobile')
      const imageDataUrl = await validateImageDimensions(file, dims.minWidth, dims.maxWidth, dims.minHeight, dims.maxHeight, 'mobile')
      // Only update mobile image - desktop image remains untouched
      backgroundImageFileMobile.value = file
      backgroundImagePreviewMobile.value = imageDataUrl
    } catch (error) {
      alert(error.message || 'Invalid image dimensions')
      // Only clear mobile image on error - desktop image remains untouched
      backgroundImageFileMobile.value = null
      backgroundImagePreviewMobile.value = null
      if (fileInputMobile.value) fileInputMobile.value.value = ''
    }
  }
}

// Remove mobile image only - does NOT affect desktop image
const removeMobileBackgroundImage = () => {
  backgroundImagePreviewMobile.value = null
  backgroundImageFileMobile.value = null
  config.value.background_image_mobile = null
  if (fileInputMobile.value) fileInputMobile.value.value = ''
  // Desktop image remains untouched
}

const addButton = () => {
  const currentModeButtons = config.value.buttons.filter(btn => !btn.mode || btn.mode === previewMode.value)
  if (currentModeButtons.length < 2) {
    config.value.buttons.push({
      text: 'Button',
      style: 'primary',
      linkType: 'product',
      productId: null,
      backgroundColor: '#F68B1E',
      textColor: '#FFFFFF',
      fontFamily: 'inherit',
      fontWeight: '600',
      fontStyle: 'normal',
      fontSize: 14,
      size: 'md',
      animation: 'none',
      animationDuration: 0.6,
      animationDelay: 0,
      x: 50,
      y: 80,
      rotation: 0,
      mode: previewMode.value,
    })
    const newIndex = currentModeButtons.length
    selectedButtonIndex.value = newIndex
    selectedTextId.value = null
    scrollToButtonCard(newIndex)
  }
}

const removeButtonByIndex = (displayIndex) => {
  // Find the actual button in the full array based on display index
  // Only consider buttons that match the current preview mode
  const currentModeButtons = config.value.buttons.filter(btn => !btn.mode || btn.mode === previewMode.value)
  const buttonToRemove = currentModeButtons[displayIndex]
  if (buttonToRemove) {
    // Verify the button matches current mode before removing
    if (!buttonToRemove.mode || buttonToRemove.mode === previewMode.value) {
      const actualIndex = config.value.buttons.findIndex(btn => btn === buttonToRemove)
      if (actualIndex !== -1) {
        config.value.buttons.splice(actualIndex, 1)
      }
      if (selectedButtonIndex.value === displayIndex) selectedButtonIndex.value = null
      else if (selectedButtonIndex.value != null && selectedButtonIndex.value > displayIndex) selectedButtonIndex.value--
    }
  }
}

const removeButton = (index) => {
  config.value.buttons.splice(index, 1)
}

const updateButtonPosition = (buttonIndex, x, y) => {
  const currentModeButtons = config.value.buttons.filter(btn => !btn.mode || btn.mode === previewMode.value)
  const btn = currentModeButtons[buttonIndex]
  if (btn && (!btn.mode || btn.mode === previewMode.value)) {
    btn.x = x
    btn.y = y
  }
}

function updateTextRotation(elementId, rotation) {
  const el = config.value.textElements.find((e) => e.id === elementId)
  if (el) el.rotation = rotation
}

function updateButtonRotation(buttonIndex, rotation) {
  const currentModeButtons = config.value.buttons.filter(btn => !btn.mode || btn.mode === previewMode.value)
  const btn = currentModeButtons[buttonIndex]
  if (btn) btn.rotation = rotation
}

const saveConfiguration = () => {
  if (!canSave.value) return

  const hasDesktopImage = !!backgroundImageFile.value
  const hasDesktopColor = backgroundTypeDesktop.value === 'color' && !!config.value.background_color
  if (!hasDesktopImage && !hasDesktopColor) {
    alert('Set desktop background: upload an image or choose a color.')
    return
  }

  const dims = props.dimensions
  const mobileRequired = dims.mobile && dims.mobile.minWidth
  const hasMobileImage = !!backgroundImageFileMobile.value
  const hasMobileColor = backgroundTypeMobile.value === 'color' && !!config.value.background_color_mobile
  if (mobileRequired && !hasMobileImage && !hasMobileColor) {
    alert('Set mobile background: upload an image or choose a color.')
    return
  }

  saving.value = true

  const formData = new FormData()
  formData.append('textElements', JSON.stringify(config.value.textElements))
  formData.append('overlay', JSON.stringify(config.value.overlay))
  formData.append('buttons', JSON.stringify(config.value.buttons))
  formData.append('slot_code', props.dimensions.slotCode || '')
  formData.append('background_color', config.value.background_color || '')
  formData.append('background_color_mobile', config.value.background_color_mobile || '')

  if (backgroundImageFile.value) {
    formData.append('background_image', backgroundImageFile.value)
  }
  if (backgroundImageFileMobile.value) {
    formData.append('background_image_mobile', backgroundImageFileMobile.value)
  }

  const postUrl = props.saveUrl || '/vendor/banner-customizer/save'
  const redirectTo = props.redirectUrl || '/vendor/banner-promotions'
  router.post(postUrl, formData, {
    forceFormData: true,
    preserveScroll: false,
    onSuccess: (page) => {
      saving.value = false
      
      // Clear all customizer data immediately after successful save
      config.value = {
        textElements: [],
        overlay: {
          desktop: { enabled: false, color: '#000000', opacity: 0.45 },
          mobile: { enabled: false, color: '#000000', opacity: 0.45 },
        },
        buttons: [],
        background_image: null,
        background_image_mobile: null,
        background_color: '#F68B1E',
        background_color_mobile: '#F68B1E',
      }
      
      // Clear file inputs
      if (fileInput.value) {
        fileInput.value.value = ''
      }
      if (fileInputMobile.value) {
        fileInputMobile.value.value = ''
      }
      
      // Clear file references completely (fresh start after save)
      backgroundImageFile.value = null
      backgroundImageFileMobile.value = null
      backgroundImagePreview.value = null
      backgroundImagePreviewMobile.value = null
      selectedTextId.value = null
      previewMode.value = 'desktop'
      
      // Show success message if available
      if (page?.props?.flash?.success) {
        alert(page.props.flash.success)
      }
      
      // Redirect to promotions (vendor) or admin-banners (admin) page
      router.visit(redirectTo, {
        preserveScroll: false,
        onFinish: () => {
          config.value = {
            textElements: [],
            overlay: { desktop: { enabled: false, color: '#000000', opacity: 0.45 }, mobile: { enabled: false, color: '#000000', opacity: 0.45 } },
            buttons: [],
            background_image: null,
            background_image_mobile: null,
            background_color: '#F68B1E',
            background_color_mobile: '#F68B1E',
          }
        }
      })
    },
    onError: (errors) => {
      saving.value = false
      console.error('Save error:', errors)
      
      // Handle validation errors
      let errorMessage = 'Failed to save banner configuration. Please try again.'
      
      if (errors?.error) {
        errorMessage = errors.error
      } else if (errors?.message) {
        errorMessage = errors.message
      } else if (typeof errors === 'string') {
        errorMessage = errors
      } else if (errors && typeof errors === 'object') {
        // Check for common validation error fields
        const errorFields = ['background_image', 'background_image_mobile', 'textElements', 'slot_code']
        for (const field of errorFields) {
          if (errors[field]) {
            errorMessage = Array.isArray(errors[field]) ? errors[field][0] : errors[field]
            break
          }
        }
      }
      
      alert(errorMessage)
    },
  })
}
</script>

<style scoped>
input[type="color"] {
  -webkit-appearance: none;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  padding: 0;
  cursor: pointer;
}

input[type="color"]::-webkit-color-swatch-wrapper {
  padding: 0;
}

input[type="color"]::-webkit-color-swatch {
  border: none;
  border-radius: 4px;
}

input[type="range"] {
  -webkit-appearance: none;
  appearance: none;
  height: 6px;
  border-radius: 3px;
  background: #e5e7eb;
  outline: none;
  transition: all 0.2s;
}

input[type="range"]:hover {
  background: #d1d5db;
}

input[type="range"]::-webkit-slider-thumb {
  -webkit-appearance: none;
  appearance: none;
  width: 16px;
  height: 16px;
  border-radius: 50%;
  background: #2563eb;
  cursor: pointer;
  transition: all 0.2s;
  box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

input[type="range"]::-webkit-slider-thumb:hover {
  background: #1d4ed8;
  transform: scale(1.15);
}

input[type="range"]::-moz-range-thumb {
  width: 16px;
  height: 16px;
  border-radius: 50%;
  background: #2563eb;
  cursor: pointer;
  border: none;
  transition: all 0.2s;
  box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

input[type="range"]::-moz-range-thumb:hover {
  background: #1d4ed8;
  transform: scale(1.15);
}

input[type="checkbox"] {
  accent-color: #2563eb;
}

.custom-scrollbar {
  scrollbar-width: thin;
  scrollbar-color: #cbd5e1 #f1f5f9;
}

.custom-scrollbar::-webkit-scrollbar {
  width: 8px;
}

.custom-scrollbar::-webkit-scrollbar-track {
  background: #f8fafc;
  border-radius: 4px;
}

.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 4px;
  border: 2px solid #f8fafc;
}

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}

/* Smooth scrolling */
.custom-scrollbar {
  scroll-behavior: smooth;
  -webkit-overflow-scrolling: touch;
}
</style>
