<template>
  <VendorDashboardLayout>
    <div class="container mx-auto p-6">
      <!-- Header -->
      <div class="mb-8">
        <div class="flex justify-between items-start mb-6">
          <div>
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white mb-2">
              {{ isEditing ? 'Edit Product' : 'Create New Product' }}
            </h1>
            <p class="text-gray-600 dark:text-gray-400">
              {{ isEditing ? 'Update your product information and settings' : 'Fill in the details below to add a new product to your store' }}
            </p>
          </div>
          <Button variant="outline" @click="router.visit('/vendor/products')" class="flex items-center gap-2">
            <i class="bi bi-arrow-left"></i>
            Back to Products
          </Button>
        </div>
      </div>

      <!-- Progress Steps -->
      <div class="mb-8 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 shadow-sm">
        <div class="flex justify-between relative">
          <div class="absolute top-1/2 left-0 right-0 h-1 bg-gray-200 dark:bg-gray-700 -translate-y-1/2 z-0">
            <div 
              class="h-full bg-gradient-to-r from-orange-500 to-red-500 transition-all duration-500"
              :style="{ width: `${((currentStep - 1) / (steps.length - 1)) * 100}%` }"
            ></div>
          </div>
          
          <div v-for="(step, index) in steps" :key="step.id" class="relative z-10 flex-1">
            <div class="flex flex-col items-center">
              <div 
                :class="[
                  'w-12 h-12 rounded-full flex items-center justify-center border-2 transition-all duration-300 cursor-pointer shadow-sm',
                  getStepStatus(step.id).bgClass,
                  getStepStatus(step.id).borderClass,
                  getStepStatus(step.id).textClass,
                  currentStep === step.id ? 'ring-4 ring-orange-200 dark:ring-orange-900/50 scale-110' : ''
                ]"
                @click="goToStep(step.id)"
              >
                <template v-if="getStepStatus(step.id).completed">
                  <i class="bi bi-check-lg text-lg font-bold"></i>
                </template>
                <template v-else>
                  <span class="font-bold">{{ step.id }}</span>
                </template>
              </div>
              <span 
                :class="[
                  'mt-3 text-xs font-semibold text-center transition-colors max-w-[100px]',
                  currentStep >= step.id 
                    ? 'text-orange-600 dark:text-orange-400' 
                    : 'text-gray-500 dark:text-gray-400'
                ]"
              >
                {{ step.name }}
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- Error Messages Display -->
      <div v-if="Object.keys(form.errors).length > 0" class="mb-6 p-5 bg-red-50 dark:bg-red-900/20 border-2 border-red-300 dark:border-red-800 rounded-xl shadow-sm">
        <div class="flex items-start gap-4">
          <div class="flex-shrink-0 w-10 h-10 rounded-full bg-red-500 flex items-center justify-center">
            <i class="bi bi-exclamation-triangle-fill text-white text-lg"></i>
          </div>
          <div class="flex-1">
            <h3 class="text-red-800 dark:text-red-200 font-bold mb-3 text-lg">Please fix the following errors:</h3>
            <ul class="space-y-2">
              <li v-for="(error, field) in form.errors" :key="field" class="flex items-start gap-2">
                <i class="bi bi-dot text-red-500 text-xl leading-none mt-0.5"></i>
                <div>
                  <strong class="text-red-800 dark:text-red-200 font-semibold capitalize">{{ field.replace(/_/g, ' ') }}:</strong>
                  <span class="text-red-700 dark:text-red-300 ml-1">{{ Array.isArray(error) ? error[0] : error }}</span>
                </div>
              </li>
            </ul>
          </div>
        </div>
      </div>

      <!-- Step Content -->
      <form @submit.prevent="handleSubmit" class="space-y-6">
        <!-- Step 1: Product Type -->
        <div v-if="currentStep === 1" class="space-y-6">
          <Card>
            <CardHeader>
              <CardTitle>Choose Product Type</CardTitle>
              <CardDescription>Select the type of product you want to create</CardDescription>
            </CardHeader>
            <CardContent class="space-y-6">
              <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Simple Product -->
                <div 
                  :class="[
                    'border-2 rounded-xl p-6 cursor-pointer transition-all duration-300 relative overflow-hidden',
                    form.type === 'simple' 
                      ? 'border-orange-500 bg-gradient-to-br from-orange-50 to-orange-100/50 dark:from-orange-900/20 dark:to-orange-800/10 shadow-lg scale-105' 
                      : 'border-gray-300 dark:border-gray-700 hover:border-orange-300 dark:hover:border-orange-700 hover:shadow-md bg-white dark:bg-gray-800'
                  ]"
                  @click="selectProductType('simple')"
                >
                  <div 
                    v-if="form.type === 'simple'"
                    class="absolute top-0 right-0 w-20 h-20 bg-orange-500/10 rounded-full -mr-10 -mt-10"
                  ></div>
                  <div class="relative z-10">
                    <div class="flex items-start justify-between mb-4">
                      <div 
                        :class="[
                          'w-12 h-12 rounded-xl flex items-center justify-center transition-all shadow-sm',
                          form.type === 'simple' 
                            ? 'bg-gradient-to-br from-orange-500 to-orange-600 text-white' 
                            : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400'
                        ]"
                      >
                        <i class="bi bi-box-seam text-xl"></i>
                      </div>
                      <div 
                        :class="[
                          'w-6 h-6 rounded-full border-2 flex items-center justify-center transition-all',
                          form.type === 'simple' 
                            ? 'border-orange-500 bg-orange-500' 
                            : 'border-gray-400 bg-white dark:bg-gray-800'
                        ]"
                      >
                        <i v-if="form.type === 'simple'" class="bi bi-check text-white text-xs font-bold"></i>
                      </div>
                    </div>
                    <h3 class="text-lg font-bold mb-2 text-gray-900 dark:text-white">Simple Product</h3>
                    <p class="text-gray-600 dark:text-gray-400 mb-4 text-sm">
                      A single product with one price, SKU, and inventory.
                    </p>
                    <div class="space-y-2 text-sm">
                      <div class="flex items-center text-gray-600 dark:text-gray-400">
                        <i class="bi bi-check-circle-fill text-orange-500 mr-2"></i>
                        <span>One price point</span>
                      </div>
                      <div class="flex items-center text-gray-600 dark:text-gray-400">
                        <i class="bi bi-check-circle-fill text-orange-500 mr-2"></i>
                        <span>Single inventory</span>
                      </div>
                      <div class="flex items-center text-gray-600 dark:text-gray-400">
                        <i class="bi bi-check-circle-fill text-orange-500 mr-2"></i>
                        <span>Easy to manage</span>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Variable Product -->
                <div 
                  :class="[
                    'border-2 rounded-xl p-6 cursor-pointer transition-all duration-300 relative overflow-hidden',
                    form.type === 'variable' 
                      ? 'border-orange-500 bg-gradient-to-br from-orange-50 to-orange-100/50 dark:from-orange-900/20 dark:to-orange-800/10 shadow-lg scale-105' 
                      : 'border-gray-300 dark:border-gray-700 hover:border-orange-300 dark:hover:border-orange-700 hover:shadow-md bg-white dark:bg-gray-800'
                  ]"
                  @click="selectProductType('variable')"
                >
                  <div 
                    v-if="form.type === 'variable'"
                    class="absolute top-0 right-0 w-20 h-20 bg-orange-500/10 rounded-full -mr-10 -mt-10"
                  ></div>
                  <div class="relative z-10">
                    <div class="flex items-start justify-between mb-4">
                      <div 
                        :class="[
                          'w-12 h-12 rounded-xl flex items-center justify-center transition-all shadow-sm',
                          form.type === 'variable' 
                            ? 'bg-gradient-to-br from-orange-500 to-orange-600 text-white' 
                            : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400'
                        ]"
                      >
                        <i class="bi bi-grid-3x3-gap text-xl"></i>
                      </div>
                      <div 
                        :class="[
                          'w-6 h-6 rounded-full border-2 flex items-center justify-center transition-all',
                          form.type === 'variable' 
                            ? 'border-orange-500 bg-orange-500' 
                            : 'border-gray-400 bg-white dark:bg-gray-800'
                        ]"
                      >
                        <i v-if="form.type === 'variable'" class="bi bi-check text-white text-xs font-bold"></i>
                      </div>
                    </div>
                    <h3 class="text-lg font-bold mb-2 text-gray-900 dark:text-white">Variable Product</h3>
                    <p class="text-gray-600 dark:text-gray-400 mb-4 text-sm">
                      Product with variations like different sizes, colors, etc.
                    </p>
                    <div class="space-y-2 text-sm">
                      <div class="flex items-center text-gray-600 dark:text-gray-400">
                        <i class="bi bi-check-circle-fill text-orange-500 mr-2"></i>
                        <span>Multiple variations</span>
                      </div>
                      <div class="flex items-center text-gray-600 dark:text-gray-400">
                        <i class="bi bi-check-circle-fill text-orange-500 mr-2"></i>
                        <span>Different prices</span>
                      </div>
                      <div class="flex items-center text-gray-600 dark:text-gray-400">
                        <i class="bi bi-check-circle-fill text-orange-500 mr-2"></i>
                        <span>Separate inventory</span>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Virtual Product -->
                <div 
                  :class="[
                    'border-2 rounded-xl p-6 cursor-pointer transition-all duration-300 relative overflow-hidden',
                    form.type === 'virtual' 
                      ? 'border-orange-500 bg-gradient-to-br from-orange-50 to-orange-100/50 dark:from-orange-900/20 dark:to-orange-800/10 shadow-lg scale-105' 
                      : 'border-gray-300 dark:border-gray-700 hover:border-orange-300 dark:hover:border-orange-700 hover:shadow-md bg-white dark:bg-gray-800'
                  ]"
                  @click="selectProductType('virtual')"
                >
                  <div 
                    v-if="form.type === 'virtual'"
                    class="absolute top-0 right-0 w-20 h-20 bg-orange-500/10 rounded-full -mr-10 -mt-10"
                  ></div>
                  <div class="relative z-10">
                    <div class="flex items-start justify-between mb-4">
                      <div 
                        :class="[
                          'w-12 h-12 rounded-xl flex items-center justify-center transition-all shadow-sm',
                          form.type === 'virtual' 
                            ? 'bg-gradient-to-br from-orange-500 to-orange-600 text-white' 
                            : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400'
                        ]"
                      >
                        <i class="bi bi-cloud-download text-xl"></i>
                      </div>
                      <div 
                        :class="[
                          'w-6 h-6 rounded-full border-2 flex items-center justify-center transition-all',
                          form.type === 'virtual' 
                            ? 'border-orange-500 bg-orange-500' 
                            : 'border-gray-400 bg-white dark:bg-gray-800'
                        ]"
                      >
                        <i v-if="form.type === 'virtual'" class="bi bi-check text-white text-xs font-bold"></i>
                      </div>
                    </div>
                    <h3 class="text-lg font-bold mb-2 text-gray-900 dark:text-white">Virtual Product</h3>
                    <p class="text-gray-600 dark:text-gray-400 mb-4 text-sm">
                      Digital products, services, or downloadable items without physical shipping.
                    </p>
                    <div class="space-y-2 text-sm">
                      <div class="flex items-center text-gray-600 dark:text-gray-400">
                        <i class="bi bi-check-circle-fill text-orange-500 mr-2"></i>
                        <span>No shipping required</span>
                      </div>
                      <div class="flex items-center text-gray-600 dark:text-gray-400">
                        <i class="bi bi-check-circle-fill text-orange-500 mr-2"></i>
                        <span>No inventory tracking</span>
                      </div>
                      <div class="flex items-center text-gray-600 dark:text-gray-400">
                        <i class="bi bi-check-circle-fill text-orange-500 mr-2"></i>
                        <span>Instant delivery</span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>
        </div>

        <!-- Step 2: Basic Information -->
        <div v-if="currentStep === 2" class="space-y-6">
          <Card>
            <CardHeader>
              <CardTitle>Basic Product Information</CardTitle>
              <CardDescription>Add essential details about your product</CardDescription>
            </CardHeader>
            <CardContent class="space-y-6">
              <!-- Product Name -->
              <div class="space-y-2">
                <Label for="name" class="flex items-center">
                  Product Name
                  <span class="text-red-500 ml-1">*</span>
                  <span class="ml-2 text-xs text-gray-500">({{ form.name.length }}/100)</span>
                </Label>
                <Input 
                  id="name" 
                  v-model="form.name" 
                  :error="form.errors.name" 
                  placeholder="e.g., Jumia Brand T-Shirt"
                  maxlength="100"
                  required
                  @input="validateStep(2)"
                />
              </div>

              <!-- Description with Quill Editor -->
              <div class="space-y-2">
                <Label for="description">Description</Label>
                <div class="border border-gray-300 dark:border-gray-700 rounded-lg overflow-hidden">
                  <QuillEditor
                    v-model:content="form.description"
                    :options="editorOptions"
                    contentType="html"
                    theme="snow"
                    @focus="validateStep(2)"
                  />
                </div>
                <div v-if="form.errors.description" class="text-sm text-red-500">
                  {{ form.errors.description }}
                </div>
              </div>

              <!-- Short Description -->
              <div class="space-y-2">
                <Label for="short_description" class="flex items-center">
                  Short Description
                  <span class="ml-2 text-xs text-gray-500">({{ form.short_description?.length || 0 }}/200)</span>
                </Label>
                <Textarea
                  id="short_description"
                  v-model="form.short_description"
                  :error="form.errors.short_description"
                  rows="3"
                  maxlength="200"
                  placeholder="Brief summary for product listings"
                  @input="validateStep(2)"
                />
              </div>
            </CardContent>
          </Card>
        </div>

        <!-- Step 3: Pricing & Inventory -->
        <div v-if="currentStep === 3" class="space-y-6">
          <!-- Simple & Virtual Product Pricing -->
          <template v-if="form.type === 'simple' || form.type === 'virtual'">
            <Card>
              <CardHeader>
                <CardTitle>Pricing & Inventory</CardTitle>
                <CardDescription>Set prices and stock for your product</CardDescription>
              </CardHeader>
              <CardContent class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                  <!-- SKU -->
                  <div class="space-y-2">
                    <Label for="sku" class="flex items-center">
                      SKU
                    </Label>
                    <Input
                      id="sku"
                      v-model="form.sku"
                      :error="form.errors.sku"
                      placeholder="Auto-generated when you save"
                      readonly
                    />
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                      SKU is generated by the system and must be unique.
                    </p>
                  </div>

                  <!-- Regular Price -->
                  <div class="space-y-2">
                    <Label for="price" class="flex items-center">
                      Regular Price (₦)
                      <span class="text-red-500 ml-1">*</span>
                    </Label>
                    <Input
                      id="price"
                      v-model="form.price"
                      type="number"
                      min="0"
                      step="0.01"
                      :error="form.errors.price"
                      required
                      @input="validateStep(3)"
                    />
                  </div>

                  <!-- Sale Price -->
                  <div class="space-y-2">
                    <Label for="sale_price">Sale Price (₦)</Label>
                    <Input
                      id="sale_price"
                      v-model="form.sale_price"
                      type="number"
                      min="0"
                      step="0.01"
                      :error="form.errors.sale_price"
                      @input="validateStep(3)"
                    />
                  </div>

                  <!-- Stock Quantity -->
                  <div v-if="form.type !== 'virtual'" class="space-y-2">
                    <Label for="stock_quantity" class="flex items-center">
                      Stock Quantity
                      <span class="text-red-500 ml-1">*</span>
                    </Label>
                    <Input
                      id="stock_quantity"
                      v-model="form.stock_quantity"
                      type="number"
                      min="0"
                      :error="form.errors.stock_quantity"
                      required
                      @input="validateStep(3)"
                    />
                  </div>
                </div>

                <!-- Weight & Dimensions Section for Simple Products -->
                <div v-if="form.type === 'simple'" class="pt-6 border-t space-y-6">
                  <div class="space-y-2">
                    <Label class="text-base font-semibold">Shipping Information</Label>
                    <p class="text-sm text-gray-500">Weight is required for shipping calculations. Dimensions are optional.</p>
                  </div>
                  
                  <!-- Weight Fields (Required) -->
                  <div class="space-y-4">
                    <div class="flex items-center gap-2">
                      <Label class="text-sm font-semibold">Weight</Label>
                      <span class="text-red-500">*</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                      <div class="space-y-2">
                        <Label for="weight">Weight Value</Label>
                        <Input
                          id="weight"
                          v-model="form.weight"
                          type="number"
                          min="0"
                          step="0.01"
                          :error="form.errors.weight"
                          placeholder="0.00"
                          required
                          @input="validateStep(3)"
                        />
                      </div>
                      <div class="space-y-2">
                        <Label for="weight_unit">Unit</Label>
                        <select 
                          id="weight_unit"
                          v-model="form.weight_unit"
                          class="w-full border rounded-lg px-3 py-2 bg-white dark:bg-gray-800"
                          required
                          @change="validateStep(3)"
                        >
                          <option value="kg">Kilograms (kg)</option>
                          <option value="g">Grams (g)</option>
                        </select>
                      </div>
                    </div>
                    <p class="text-xs text-gray-500">
                      Weight will be used to calculate shipping costs based on the price per kg set by admin.
                    </p>
                  </div>

                  <!-- Dimension Fields (Optional) -->
                  <div class="space-y-4 pt-4 border-t">
                    <div class="flex items-center gap-2">
                      <Label class="text-sm font-semibold">Dimensions (Optional)</Label>
                      <span class="text-xs text-gray-500">Not all products have dimensions</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                      <div class="space-y-2">
                        <Label for="length">Length</Label>
                        <Input
                          id="length"
                          v-model="form.length"
                          type="number"
                          min="0"
                          step="0.01"
                          :error="form.errors.length"
                          placeholder="Optional"
                          @input="validateStep(3)"
                        />
                      </div>
                      <div class="space-y-2">
                        <Label for="width">Width</Label>
                        <Input
                          id="width"
                          v-model="form.width"
                          type="number"
                          min="0"
                          step="0.01"
                          :error="form.errors.width"
                          placeholder="Optional"
                          @input="validateStep(3)"
                        />
                      </div>
                      <div class="space-y-2">
                        <Label for="height">Height</Label>
                        <Input
                          id="height"
                          v-model="form.height"
                          type="number"
                          min="0"
                          step="0.01"
                          :error="form.errors.height"
                          placeholder="Optional"
                          @input="validateStep(3)"
                        />
                      </div>
                      <div class="space-y-2">
                        <Label for="dimension_unit">Unit</Label>
                        <select 
                          id="dimension_unit"
                          v-model="form.dimension_unit"
                          class="w-full border rounded-lg px-3 py-2 bg-white dark:bg-gray-800"
                          @change="validateStep(3)"
                        >
                          <option value="cm">Centimeters (cm)</option>
                          <option value="m">Meters (m)</option>
                          <option value="in">Inches (in)</option>
                        </select>
                      </div>
                    </div>
                    <p class="text-xs text-gray-500">
                      Dimensions are optional and can be used for additional shipping calculations if needed.
                    </p>
                  </div>
                </div>

              </CardContent>
            </Card>
          </template>

          <!-- Variable Product - Attributes -->
          <template v-else-if="form.type === 'variable'">
            <!-- Attributes Section -->
            <Card>
              <CardHeader>
                <CardTitle>Attributes</CardTitle>
                <CardDescription>Define product attributes like Color, Size, etc.</CardDescription>
              </CardHeader>
              <CardContent class="space-y-6">
                <div 
                  v-for="(attribute, index) in form.attributes" 
                  :key="index"
                  class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 space-y-4"
                >
                  <div class="flex justify-between items-center">
                    <div class="flex items-center space-x-3">
                      <div class="w-8 h-8 rounded bg-gray-100 dark:bg-gray-800 flex items-center justify-center">
                        <i class="bi bi-tag text-gray-500"></i>
                      </div>
                      <div>
                        <h3 class="font-semibold">Attribute {{ index + 1 }}</h3>
                        <p class="text-sm text-gray-500">
                          Add options for this attribute
                        </p>
                      </div>
                    </div>
                    <Button
                      type="button"
                      variant="ghost"
                      size="sm"
                      @click="removeAttribute(index)"
                    >
                      <i class="bi bi-trash text-red-500"></i>
                    </Button>
                  </div>
                  
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Attribute Name -->
                    <div class="space-y-2">
                      <Label>Name *</Label>
                      <Input 
                        v-model="attribute.name" 
                        placeholder="e.g., Color, Size, Material"
                        @input="validateStep(3)"
                        required
                      />
                    </div>
                    
                    <!-- Attribute Type -->
                    <div class="space-y-2">
                      <Label>Type *</Label>
                      <select 
                        v-model="attribute.type" 
                        class="w-full border rounded-lg px-3 py-2 bg-white dark:bg-gray-800"
                        @change="handleAttributeTypeChange(index)"
                      >
                        <option value="select">Dropdown</option>
                        <option value="color">Color Swatch</option>
                        <option value="image">Image Swatch</option>
                        <option value="text">Text</option>
                      </select>
                    </div>
                  </div>
                  
                  <!-- Color Swatch Options -->
                  <div v-if="attribute.type === 'color'" class="space-y-3">
                    <Label>Color Options</Label>
                    <div class="space-y-3">
                      <div 
                        v-for="(option, optIndex) in attribute.options" 
                        :key="optIndex"
                        class="flex items-center justify-between p-3 border border-gray-200 dark:border-gray-700 rounded-lg"
                      >
                        <div class="flex items-center space-x-3">
                          <!-- Color Preview -->
                          <div 
                            class="w-8 h-8 rounded border border-gray-300"
                            :style="{ backgroundColor: option.color || '#ccc' }"
                          ></div>
                          <div>
                            <input
                              type="text"
                              v-model="option.name"
                              placeholder="Color name"
                              class="border-0 p-0 bg-transparent focus:ring-0"
                              @input="validateStep(3)"
                            />
                            <input
                              type="color"
                              v-model="option.color"
                              class="mt-1 w-6 h-6 cursor-pointer"
                              @input="validateStep(3)"
                            />
                          </div>
                        </div>
                        <Button
                          type="button"
                          variant="ghost"
                          size="sm"
                          @click="removeAttributeOption(index, optIndex)"
                        >
                          <i class="bi bi-x-lg text-gray-500"></i>
                        </Button>
                      </div>
                    </div>
                    
                    <!-- Add Color Button -->
                    <Button 
                      type="button" 
                      variant="outline" 
                      size="sm"
                      @click="addColorOption(index)"
                    >
                      <i class="bi bi-plus-circle mr-2"></i>
                      Add Color
                    </Button>
                  </div>
                  
                  <!-- Text/Select Options -->
                  <div v-else class="space-y-3">
                    <Label class="flex items-center">
                      Options *
                      <span class="ml-2 text-xs text-gray-500">(comma-separated)</span>
                    </Label>
                    <div class="flex items-center space-x-2">
                      <Input 
                        v-model="attribute.optionsInput" 
                        :placeholder="getOptionsPlaceholder(attribute.type)"
                        @keydown.enter.prevent="addAttributeOptions(index)"
                        @input="validateStep(3)"
                      />
                      <Button 
                        type="button" 
                        variant="outline" 
                        @click="addAttributeOptions(index)"
                      >
                        Add
                      </Button>
                    </div>
                    
                    <!-- Options Display -->
                    <div class="flex flex-wrap gap-2 mt-2">
                      <template v-if="attribute.type === 'image'">
                        <div 
                          v-for="(option, optIndex) in attribute.options" 
                          :key="optIndex"
                          class="relative group"
                        >
                          <div class="w-16 h-16 border rounded-lg overflow-hidden">
                            <img 
                              :src="option.image || '/placeholder-image.jpg'" 
                              class="w-full h-full object-cover"
                              alt=""
                            />
                          </div>
                          <div class="absolute -top-1 -right-1 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer"
                            @click="removeAttributeOption(index, optIndex)"
                          >
                            <i class="bi bi-x text-xs"></i>
                          </div>
                          <p class="text-xs text-center mt-1 truncate w-16">{{ option.name }}</p>
                        </div>
                        <div 
                          class="w-16 h-16 border-2 border-dashed border-gray-300 rounded-lg flex items-center justify-center cursor-pointer hover:border-jumia-yellow"
                          @click="openImageUpload(index)"
                        >
                          <i class="bi bi-plus text-2xl text-gray-400"></i>
                        </div>
                      </template>
                      
                      <template v-else>
                        <Badge
                          v-for="(option, optIndex) in attribute.options" 
                          :key="optIndex"
                          variant="secondary"
                          class="flex items-center group"
                        >
                          {{ typeof option === 'object' ? option.name : option }}
                          <X 
                            class="ml-1 h-3 w-3 cursor-pointer opacity-0 group-hover:opacity-100 transition-opacity" 
                            @click="removeAttributeOption(index, optIndex)" 
                          />
                        </Badge>
                      </template>
                    </div>
                  </div>
                  
                  <!-- Variation Settings -->
                  <div class="pt-3 border-t border-gray-200 dark:border-gray-700">
                    <div class="flex items-center space-x-2">
                      <Checkbox 
                        :id="`used-for-variations-${index}`" 
                        v-model:checked="attribute.used_for_variations"
                        @update:checked="validateStep(3)"
                      />
                      <Label :for="`used-for-variations-${index}`">
                        Use for variations
                      </Label>
                    </div>
                    <div class="flex items-center space-x-2 mt-2">
                      <Checkbox 
                        :id="`visible-on-product-page-${index}`" 
                        v-model:checked="attribute.visible"
                        @update:checked="validateStep(3)"
                      />
                      <Label :for="`visible-on-product-page-${index}`">
                        Visible on product page
                      </Label>
                    </div>
                  </div>
                </div>

                <!-- Add Attribute Button -->
                <Button 
                  type="button" 
                  variant="outline" 
                  class="w-full"
                  @click="addAttribute"
                >
                  <i class="bi bi-plus-circle mr-2"></i>
                  Add Attribute
                </Button>

                <!-- Generate Variations Button -->
                <div v-if="attributesForVariations.length > 0" class="pt-4 border-t">
                  <div class="flex items-center justify-between mb-4">
                    <div>
                      <h4 class="font-semibold">Generate Variations</h4>
                      <p class="text-sm text-gray-500">
                        Create all possible combinations of selected attributes
                      </p>
                    </div>
                    <Button 
                      type="button" 
                      @click="generateVariations"
                      :disabled="generatingVariations || !canGenerateVariations"
                    >
                      <i v-if="generatingVariations" class="bi bi-arrow-clockwise animate-spin mr-2"></i>
                      <i v-else class="bi bi-magic mr-2"></i>
                      Generate All Variations
                    </Button>
                  </div>
                  
                  <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
                    <div class="flex items-center">
                      <i class="bi bi-info-circle text-blue-500 mr-3"></i>
                      <div>
                        <p class="text-sm text-blue-800 dark:text-blue-300">
                          {{ attributesForVariations.length }} attribute(s) will be used for variations.
                          This will create {{ totalPossibleVariations }} variations.
                        </p>
                      </div>
                    </div>
                  </div>
                </div>
              </CardContent>
            </Card>

            <!-- Variations Section -->
            <Card v-if="form.variations.length > 0">
              <CardHeader>
                <div class="flex justify-between items-center">
                  <div>
                    <CardTitle>Variations ({{ form.variations.length }})</CardTitle>
                    <CardDescription>Manage pricing, inventory, and images for each variation</CardDescription>
                  </div>
                  <div class="flex items-center space-x-2">
                    <Button 
                      type="button" 
                      variant="outline" 
                      size="sm"
                      @click="bulkEditVariations"
                    >
                      <i class="bi bi-pencil-square mr-2"></i>
                      Bulk Edit
                    </Button>
                    <Button 
                      type="button" 
                      variant="outline" 
                      size="sm"
                      @click="exportVariations"
                    >
                      <i class="bi bi-download mr-2"></i>
                      Export CSV
                    </Button>
                  </div>
                </div>
              </CardHeader>
              <CardContent>
                <!-- Variation Filters -->
                <div class="mb-6 p-4 border border-gray-200 dark:border-gray-700 rounded-lg">
                  <div class="flex flex-wrap gap-3 items-center">
                    <span class="text-sm font-medium">Filter by:</span>
                    <div 
                      v-for="(attribute, index) in attributesForVariations" 
                      :key="index"
                      class="flex items-center space-x-2"
                    >
                      <Label class="text-sm whitespace-nowrap">{{ attribute.name }}:</Label>
                      <select 
                        v-model="variationFilters[attribute.name]"
                        class="border rounded px-2 py-1 text-sm min-w-[100px]"
                        @change="filterVariations"
                      >
                        <option value="">All</option>
                        <option 
                          v-for="option in attribute.options" 
                          :key="typeof option === 'object' ? option.name : option"
                          :value="typeof option === 'object' ? option.name : option"
                        >
                          {{ typeof option === 'object' ? option.name : option }}
                        </option>
                      </select>
                    </div>
                    <Button 
                      type="button" 
                      variant="ghost" 
                      size="sm"
                      @click="clearFilters"
                    >
                      Clear Filters
                    </Button>
                  </div>
                </div>

                <!-- Variations Table -->
                <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                  <table class="w-full">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                      <tr>
                        <th v-for="attribute in attributesForVariations" :key="attribute.name" 
                            class="text-left py-3 px-4 border-b font-medium text-sm">
                          {{ attribute.name }}
                        </th>
                        <th class="text-left py-3 px-4 border-b font-medium text-sm">SKU</th>
                        <th class="text-left py-3 px-4 border-b font-medium text-sm">Price (₦)</th>
                        <th class="text-left py-3 px-4 border-b font-medium text-sm">Sale Price (₦)</th>
                        <th class="text-left py-3 px-4 border-b font-medium text-sm">Stock</th>
                        <th class="text-left py-3 px-4 border-b font-medium text-sm">Image</th>
                        <th class="text-left py-3 px-4 border-b font-medium text-sm">Actions</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr 
                        v-for="(variation, index) in filteredVariations" 
                        :key="index"
                        class="border-b hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
                      >
                        <!-- Attribute Values -->
                        <td 
                          v-for="attribute in attributesForVariations" 
                          :key="attribute.name"
                          class="py-3 px-4"
                        >
                          <div class="flex items-center space-x-2">
                            <template v-if="attribute.type === 'color'">
                              <div 
                                class="w-6 h-6 rounded border border-gray-300"
                                :style="{ 
                                  backgroundColor: getColorValue(attribute.name, variation.attributes[attribute.name])
                                }"
                              ></div>
                              <span class="text-sm">{{ variation.attributes[attribute.name] }}</span>
                            </template>
                            <template v-else-if="attribute.type === 'image'">
                              <div class="w-8 h-8 border rounded overflow-hidden">
                                <img 
                                  :src="getImageValue(attribute.name, variation.attributes[attribute.name])" 
                                  class="w-full h-full object-cover"
                                  alt=""
                                />
                              </div>
                              <span class="text-sm">{{ variation.attributes[attribute.name] }}</span>
                            </template>
                            <template v-else>
                              <span class="text-sm">{{ variation.attributes[attribute.name] }}</span>
                            </template>
                          </div>
                        </td>
                        
                        <!-- SKU -->
                        <td class="py-3 px-4">
                          <Input 
                            v-model="variation.sku" 
                            size="sm"
                            class="min-w-[120px]"
                            placeholder="Auto-generated"
                            readonly
                          />
                        </td>
                        
                        <!-- Price -->
                        <td class="py-3 px-4">
                          <Input 
                            v-model="variation.price" 
                            type="number"
                            min="0"
                            step="0.01"
                            size="sm"
                            class="min-w-[100px]"
                            @input="validateStep(3)"
                          />
                        </td>
                        
                        <!-- Sale Price -->
                        <td class="py-3 px-4">
                          <Input 
                            v-model="variation.sale_price" 
                            type="number"
                            min="0"
                            step="0.01"
                            size="sm"
                            class="min-w-[100px]"
                            @input="validateStep(3)"
                          />
                        </td>
                        
                        <!-- Stock -->
                        <td class="py-3 px-4">
                          <Input 
                            v-model="variation.stock_quantity" 
                            type="number"
                            min="0"
                            size="sm"
                            class="min-w-[80px]"
                            @input="validateStep(3)"
                          />
                        </td>
                        
                        <!-- Image -->
                        <td class="py-3 px-4">
                          <div class="relative group">
                            <div 
                              v-if="variation.image"
                              class="w-12 h-12 border rounded overflow-hidden relative cursor-pointer"
                              @click.stop="openVariationImageUpload(index, $event)"
                              title="Click to change image"
                            >
                              <img 
                                :src="variation.image" 
                                class="w-full h-full object-cover"
                                alt="Variation image"
                              />
                              <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-40 transition-all flex items-center justify-center">
                                <i class="bi bi-pencil text-white opacity-0 group-hover:opacity-100 transition-opacity"></i>
                              </div>
                              <button
                                type="button"
                                @click.stop="removeVariationImage(index)"
                                class="absolute -top-1 -right-1 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs hover:bg-red-600 transition-colors z-10"
                                title="Remove image"
                              >
                                <i class="bi bi-x"></i>
                              </button>
                            </div>
                            <button
                              v-else
                              type="button"
                              @click.stop="openVariationImageUpload(index, $event)"
                              class="w-12 h-12 border-2 border-dashed border-gray-300 dark:border-gray-600 rounded flex items-center justify-center hover:border-jumia-yellow hover:bg-jumia-yellow/5 transition-all cursor-pointer"
                              title="Upload variation image"
                            >
                              <i class="bi bi-plus text-gray-400 hover:text-jumia-yellow"></i>
                            </button>
                          </div>
                        </td>
                        
                        <!-- Actions -->
                        <td class="py-3 px-4">
                          <div class="flex items-center space-x-2">
                            <Button
                              type="button"
                              variant="ghost"
                              size="sm"
                              @click="duplicateVariation(index)"
                              title="Duplicate"
                            >
                              <i class="bi bi-copy text-gray-600"></i>
                            </Button>
                            <Button
                              type="button"
                              variant="ghost"
                              size="sm"
                              @click="removeVariation(index)"
                              title="Delete"
                            >
                              <i class="bi bi-trash text-red-500"></i>
                            </Button>
                          </div>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                  
                  <!-- No variations message -->
                  <div 
                    v-if="filteredVariations.length === 0 && form.variations.length > 0"
                    class="p-8 text-center text-gray-500"
                  >
                    <i class="bi bi-filter-circle text-3xl mb-3"></i>
                    <p>No variations match the current filters</p>
                    <Button 
                      type="button" 
                      variant="outline" 
                      size="sm"
                      class="mt-3"
                      @click="clearFilters"
                    >
                      Clear Filters
                    </Button>
                  </div>
                </div>

                <!-- Bulk Actions -->
                <div class="mt-4 flex justify-between items-center">
                  <div class="flex items-center space-x-2">
                    <Checkbox 
                      id="select-all" 
                      v-model:checked="selectAllVariations"
                      @update:checked="toggleSelectAllVariations"
                    />
                    <Label for="select-all">Select All ({{ selectedVariations.length }})</Label>
                  </div>
                  
                  <div class="flex items-center space-x-2" v-if="selectedVariations.length > 0">
                    <span class="text-sm text-gray-600">
                      {{ selectedVariations.length }} variation(s) selected
                    </span>
                    <Button 
                      type="button" 
                      variant="outline" 
                      size="sm"
                      @click="bulkDeleteVariations"
                    >
                      Delete Selected
                    </Button>
                  </div>
                </div>
              </CardContent>
            </Card>

            <!-- Weight & Dimensions Section for Variable Products -->
            <Card v-if="form.type === 'variable'">
              <CardHeader>
                <CardTitle>Shipping Information</CardTitle>
                <CardDescription>Weight is required for shipping calculations. Dimensions are optional.</CardDescription>
              </CardHeader>
              <CardContent class="space-y-6">
                <!-- Weight Fields (Required) -->
                <div class="space-y-4">
                  <div class="flex items-center gap-2">
                    <Label class="text-sm font-semibold">Weight</Label>
                    <span class="text-red-500">*</span>
                  </div>
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-2">
                      <Label for="weight_var">Weight Value</Label>
                      <Input
                        id="weight_var"
                        v-model="form.weight"
                        type="number"
                        min="0"
                        step="0.01"
                        :error="form.errors.weight"
                        placeholder="0.00"
                        required
                        @input="validateStep(3)"
                      />
                    </div>
                    <div class="space-y-2">
                      <Label for="weight_unit_var">Unit</Label>
                      <select 
                        id="weight_unit_var"
                        v-model="form.weight_unit"
                        class="w-full border rounded-lg px-3 py-2 bg-white dark:bg-gray-800"
                        required
                        @change="validateStep(3)"
                      >
                        <option value="kg">Kilograms (kg)</option>
                        <option value="g">Grams (g)</option>
                      </select>
                    </div>
                  </div>
                  <p class="text-xs text-gray-500">
                    Weight will be used to calculate shipping costs based on the price per kg set by admin.
                  </p>
                </div>

                <!-- Dimension Fields (Optional) -->
                <div class="space-y-4 pt-4 border-t">
                  <div class="flex items-center gap-2">
                    <Label class="text-sm font-semibold">Dimensions (Optional)</Label>
                    <span class="text-xs text-gray-500">Not all products have dimensions</span>
                  </div>
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-2">
                      <Label for="length_var">Length</Label>
                      <Input
                        id="length_var"
                        v-model="form.length"
                        type="number"
                        min="0"
                        step="0.01"
                        :error="form.errors.length"
                        placeholder="Optional"
                        @input="validateStep(3)"
                      />
                    </div>
                    <div class="space-y-2">
                      <Label for="width_var">Width</Label>
                      <Input
                        id="width_var"
                        v-model="form.width"
                        type="number"
                        min="0"
                        step="0.01"
                        :error="form.errors.width"
                        placeholder="Optional"
                        @input="validateStep(3)"
                      />
                    </div>
                    <div class="space-y-2">
                      <Label for="height_var">Height</Label>
                      <Input
                        id="height_var"
                        v-model="form.height"
                        type="number"
                        min="0"
                        step="0.01"
                        :error="form.errors.height"
                        placeholder="Optional"
                        @input="validateStep(3)"
                      />
                    </div>
                    <div class="space-y-2">
                      <Label for="dimension_unit_var">Unit</Label>
                      <select 
                        id="dimension_unit_var"
                        v-model="form.dimension_unit"
                        class="w-full border rounded-lg px-3 py-2 bg-white dark:bg-gray-800"
                        @change="validateStep(3)"
                      >
                        <option value="cm">Centimeters (cm)</option>
                        <option value="m">Meters (m)</option>
                        <option value="in">Inches (in)</option>
                      </select>
                    </div>
                  </div>
                  <p class="text-xs text-gray-500">
                    Dimensions are optional and can be used for additional shipping calculations if needed.
                  </p>
                </div>
              </CardContent>
            </Card>
          </template>
        </div>

        <!-- Step 4: Media & Categories -->
        <div v-if="currentStep === 4" class="space-y-6">
          <!-- Image Upload with Drag & Drop -->
          <Card>
            <CardHeader>
              <CardTitle>Product Images</CardTitle>
              <CardDescription>Upload product images. First image will be featured</CardDescription>
            </CardHeader>
            <CardContent>
              <div 
                ref="dropZone"
                :class="[
                  'border-2 border-dashed rounded-lg p-8 text-center transition-all',
                  isDragging ? 'border-jumia-yellow bg-jumia-yellow/5' : 'border-gray-300 dark:border-gray-700'
                ]"
                @dragover.prevent="handleDragOver"
                @dragleave.prevent="handleDragLeave"
                @drop.prevent="handleDrop"
              >
                <!-- Hidden file input - always available -->
                <input
                  type="file"
                  ref="fileInput"
                  @change="handleFileSelect"
                  accept="image/*"
                  multiple
                  class="hidden"
                />
                
                <div v-if="!productImages.length" class="space-y-4">
                  <i class="bi bi-cloud-arrow-up text-4xl text-gray-400"></i>
                  <div>
                    <p class="text-gray-600 dark:text-gray-400">
                      Drag & drop images here
                    </p>
                    <p class="text-sm text-gray-500 mt-1">or</p>
                  </div>
                  <Button 
                    type="button" 
                    variant="outline"
                    @click="handleAddMoreImages"
                  >
                    <i class="bi bi-upload mr-2"></i>
                    Browse Files
                  </Button>
                  <p class="text-xs text-gray-500 mt-2">
                    Supported formats: JPG, PNG, WEBP. Max 500KB per image.
                  </p>
                </div>
                
                <div v-else>
                  <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4 mb-6">
                    <div 
                      v-for="(image, index) in productImages" 
                      :key="index"
                      class="relative group"
                      draggable="true"
                      @dragstart="onDragStart(index)"
                      @dragover.prevent
                      @drop.prevent="onDrop(index)"
                      :class="{ 'col-span-2 row-span-2': index === 0 }"
                    >
                      <img 
                        :src="getImageSrc(image)" 
                        class="w-full h-32 object-cover rounded-lg cursor-move"
                        :class="{ 'h-64': index === 0 }"
                        alt="Product image"
                        @error="handleImageError($event, index)"
                      />
                      <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-40 transition-all rounded-lg flex items-center justify-center opacity-0 group-hover:opacity-100">
                        <div class="flex space-x-2">
                          <Button
                            type="button"
                            size="icon"
                            variant="secondary"
                            class="bg-white hover:bg-gray-100"
                            @click="setFeaturedImage(index)"
                            v-if="index !== 0"
                            title="Set as featured"
                          >
                            <i class="bi bi-star"></i>
                          </Button>
                          <Button
                            type="button"
                            size="icon"
                            variant="destructive"
                            class="bg-red-500 hover:bg-red-600"
                            @click="removeImage(index)"
                            title="Remove image"
                          >
                            <i class="bi bi-trash"></i>
                          </Button>
                        </div>
                      </div>
                      <div 
                        v-if="index === 0"
                        class="absolute top-2 left-2 bg-jumia-yellow text-black text-xs px-2 py-1 rounded flex items-center"
                      >
                        <i class="bi bi-star-fill mr-1"></i> Featured
                      </div>
                      <div class="absolute top-2 right-2 bg-black bg-opacity-50 text-white text-xs px-2 py-1 rounded">
                        {{ index + 1 }}
                      </div>
                    </div>
                    
                    <!-- Add More Button -->
                    <div 
                      class="border-2 border-dashed border-gray-300 dark:border-gray-700 rounded-lg flex flex-col items-center justify-center p-4 cursor-pointer hover:border-orange-500 dark:hover:border-orange-500 transition-all bg-gray-50 dark:bg-gray-800/50"
                      @click="handleAddMoreImages"
                    >
                      <i class="bi bi-plus-circle text-2xl text-gray-400 dark:text-gray-500 mb-2"></i>
                      <p class="text-sm text-gray-600 dark:text-gray-400 font-medium">Add More</p>
                    </div>
                  </div>
                  
                  <div class="flex items-center justify-between text-sm text-gray-500">
                    <div class="flex items-center">
                      <i class="bi bi-info-circle mr-2"></i>
                      <span>Drag images to reorder. First image is featured.</span>
                    </div>
                    <div class="flex items-center">
                      <i class="bi bi-image mr-2"></i>
                      <span>{{ productImages.length }} image(s) uploaded</span>
                    </div>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>

          <!-- Categories & Tags -->
          <Card>
            <CardHeader>
              <CardTitle>Categories & Tags</CardTitle>
              <CardDescription>Organize your product for better discoverability</CardDescription>
            </CardHeader>
            <CardContent class="space-y-6">
              <!-- Categories - Searchable Multi-Select Dropdown -->
              <div class="space-y-3">
                <Label>Categories</Label>
                
                <!-- Dropdown Trigger Button -->
                <div class="relative" ref="categoryDropdownRef">
                  <button
                    type="button"
                    @click="showCategoryDropdown = !showCategoryDropdown"
                    class="w-full flex items-center justify-between px-4 py-2.5 border border-gray-300 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 hover:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-colors"
                  >
                    <span class="text-sm text-gray-700 dark:text-gray-300">
                      {{ form.categories.length > 0 ? `${form.categories.length} category(ies) selected` : 'Select categories...' }}
                    </span>
                    <i 
                      class="bi transition-transform"
                      :class="showCategoryDropdown ? 'bi-chevron-up' : 'bi-chevron-down'"
                    ></i>
                  </button>
                  
                  <!-- Dropdown Menu -->
                  <div 
                    v-if="showCategoryDropdown"
                    class="absolute z-50 w-full mt-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg shadow-xl"
                    @click.stop
                  >
                    <!-- Search Input -->
                    <div class="p-3 border-b border-gray-200 dark:border-gray-700">
                      <div class="relative">
                        <Input
                          v-model="categorySearchQuery"
                          placeholder="Search categories and subcategories..."
                          class="pr-10"
                          @input="categorySearchQuery = $event.target.value"
                        />
                        <i class="bi bi-search absolute right-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                      </div>
                    </div>
                    
                    <!-- Categories and Subcategories List -->
                    <div class="max-h-80 overflow-y-auto">
                      <div 
                        v-if="filteredCategoriesTree.length === 0"
                        class="p-4 text-center text-gray-500 text-sm"
                      >
                        No categories found
                      </div>
                      
                      <div v-for="category in filteredCategoriesTree" :key="category.id" class="border-b border-gray-100 dark:border-gray-700 last:border-b-0">
                        <!-- Parent Category -->
                        <div 
                          :class="[
                            'flex items-center justify-between px-4 py-3 cursor-pointer transition-colors hover:bg-gray-50 dark:hover:bg-gray-700',
                            form.categories.includes(category.id) && 'bg-orange-50 dark:bg-orange-900/20'
                          ]"
                          @click.stop="toggleCategory(category.id)"
                        >
                          <div class="flex items-center space-x-3 flex-1 min-w-0">
                            <div class="w-8 h-8 rounded bg-gray-100 dark:bg-gray-800 flex items-center justify-center flex-shrink-0">
                              <i class="bi text-gray-500" :class="category.icon ? `bi-${category.icon}` : 'bi-folder'"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                              <p class="font-semibold text-sm truncate">{{ category.name }}</p>
                              <p class="text-xs text-gray-500">{{ category.products_count || 0 }} products</p>
                            </div>
                          </div>
                          <div class="flex items-center space-x-2 flex-shrink-0">
                            <i 
                              v-if="form.categories.includes(category.id)"
                              class="bi bi-check-circle-fill text-orange-500"
                            ></i>
                            <i 
                              v-else
                              class="bi bi-circle text-gray-300"
                            ></i>
                          </div>
                        </div>
                        
                        <!-- Subcategories -->
                        <div v-if="category.children && category.children.length > 0" class="bg-gray-50 dark:bg-gray-900/50">
                          <div 
                            v-for="subcategory in category.children" 
                            :key="subcategory.id"
                            :class="[
                              'flex items-center justify-between pl-12 pr-4 py-2.5 cursor-pointer transition-colors hover:bg-gray-100 dark:hover:bg-gray-700',
                              form.categories.includes(subcategory.id) && 'bg-orange-50 dark:bg-orange-900/20'
                            ]"
                            @click.stop="toggleCategory(subcategory.id)"
                          >
                            <div class="flex items-center space-x-2 flex-1 min-w-0">
                              <i class="bi bi-chevron-right text-xs text-gray-400 flex-shrink-0"></i>
                              <div class="flex-1 min-w-0">
                                <p class="font-medium text-sm truncate">{{ subcategory.name }}</p>
                              </div>
                            </div>
                            <div class="flex items-center space-x-2 flex-shrink-0">
                              <i 
                                v-if="form.categories.includes(subcategory.id)"
                                class="bi bi-check-circle-fill text-orange-500 text-sm"
                              ></i>
                              <i 
                                v-else
                                class="bi bi-circle text-gray-300 text-sm"
                              ></i>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                
                <!-- Category Validation Message -->
                <div v-if="form.categories.length === 0" class="p-3 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg">
                  <div class="flex items-start gap-2">
                    <i class="bi bi-exclamation-triangle-fill text-yellow-600 dark:text-yellow-400 mt-0.5"></i>
                    <div>
                      <p class="text-sm font-semibold text-yellow-800 dark:text-yellow-200">At least one category is required</p>
                      <p class="text-xs text-yellow-700 dark:text-yellow-300 mt-1">Please select at least one category before proceeding to the next step.</p>
                    </div>
                  </div>
                </div>

                <!-- Selected Categories Display -->
                <div v-if="form.categories.length > 0" class="space-y-2">
                  <Label class="text-sm text-gray-600 dark:text-gray-400">Selected Categories ({{ form.categories.length }})</Label>
                  <div class="flex flex-wrap gap-2 min-h-[40px] p-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-gray-50 dark:bg-gray-900/50">
                    <Badge
                      v-for="categoryId in form.categories"
                      :key="categoryId"
                      variant="secondary"
                      class="flex items-center gap-2 group cursor-pointer"
                    >
                      <i class="bi bi-folder text-xs"></i>
                      <span>{{ getCategoryName(categoryId) }}</span>
                      <X 
                        class="h-3 w-3 cursor-pointer opacity-70 group-hover:opacity-100 transition-opacity" 
                        @click.stop="removeCategory(categoryId)" 
                      />
                    </Badge>
                  </div>
                </div>
              </div>

              <!-- Tags -->
              <div class="space-y-3">
                <Label>Tags</Label>
                <div class="space-y-4">
                  <div class="flex items-center space-x-2">
                    <Input
                      v-model="tagInput"
                      placeholder="Add tags (press Enter or comma to add)"
                      @keydown="handleTagInput"
                      class="flex-1"
                    />
                    <Button 
                      type="button" 
                      variant="outline"
                      @click="addTagFromInput"
                      :disabled="!tagInput.trim()"
                    >
                      Add
                    </Button>
                  </div>
                  
                  <div class="flex flex-wrap gap-2 min-h-[40px]">
                    <Badge
                      v-for="tag in form.tags"
                      :key="tag"
                      variant="secondary"
                      class="flex items-center group"
                    >
                      {{ tag }}
                      <X 
                        class="ml-1 h-3 w-3 cursor-pointer opacity-0 group-hover:opacity-100 transition-opacity" 
                        @click="removeTag(tag)" 
                      />
                    </Badge>
                    <p v-if="!form.tags.length" class="text-gray-500 text-sm flex items-center">
                      <i class="bi bi-tags mr-2"></i>
                      No tags added yet
                    </p>
                  </div>
                </div>
              </div>

              <!-- Additional Options -->
              <div class="pt-4 border-t space-y-4">
                <div class="flex items-center justify-between">
                  <div class="space-y-0.5">
                    <Label>Featured Product</Label>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                      Highlight this product as featured
                    </p>
                  </div>
                  <Switch v-model:checked="form.featured" />
                </div>
                
                <div class="flex items-center justify-between">
                  <div class="space-y-0.5">
                    <Label>Allow Reviews</Label>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                      Enable customer reviews for this product
                    </p>
                  </div>
                  <Switch v-model:checked="form.allow_reviews" />
                </div>
              </div>
            </CardContent>
          </Card>
        </div>

        <!-- Step 5: SEO Settings -->
        <div v-if="currentStep === 5" class="space-y-6">
          <Card>
            <CardHeader>
              <CardTitle>SEO Settings</CardTitle>
              <CardDescription>Optimize your product for search engines</CardDescription>
            </CardHeader>
            <CardContent class="space-y-6">
              <!-- Meta Title -->
              <div class="space-y-2">
                <Label for="meta_title" class="flex items-center">
                  Meta Title
                  <span class="ml-2 text-xs text-gray-500">({{ form.meta_title?.length || 0 }}/60)</span>
                </Label>
                <Input
                  id="meta_title"
                  v-model="form.meta_title"
                  :error="form.errors.meta_title"
                  placeholder="e.g., Best Quality T-Shirt - Jumia"
                  maxlength="60"
                  @input="validateStep(5)"
                />
                <p class="text-xs text-gray-500">
                  Recommended: 50-60 characters. Leave empty to use product name.
                </p>
              </div>

              <!-- Meta Description -->
              <div class="space-y-2">
                <Label for="meta_description" class="flex items-center">
                  Meta Description
                  <span class="ml-2 text-xs text-gray-500">({{ form.meta_description?.length || 0 }}/160)</span>
                </Label>
                <Textarea
                  id="meta_description"
                  v-model="form.meta_description"
                  :error="form.errors.meta_description"
                  rows="4"
                  maxlength="160"
                  placeholder="A brief description of your product for search engines..."
                  @input="validateStep(5)"
                />
                <p class="text-xs text-gray-500">
                  Recommended: 120-160 characters. This appears in search engine results.
                </p>
              </div>

              <!-- Slug -->
              <div class="space-y-2">
                <Label for="slug" class="flex items-center">
                  URL Slug
                  <span class="ml-2 text-xs text-gray-500">({{ form.slug?.length || 0 }}/255)</span>
                </Label>
                <div class="flex items-center gap-2">
                  <Input
                    id="slug"
                    v-model="form.slug"
                    :error="form.errors.slug"
                    placeholder="Auto-generated from product name"
                    maxlength="255"
                    @input="validateStep(5)"
                    class="flex-1"
                  />
                  <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="generateSlugFromName"
                    title="Regenerate slug from product name"
                  >
                    <i class="bi bi-arrow-clockwise"></i>
                  </Button>
                </div>
                <p class="text-xs text-gray-500">
                  Auto-generated from product name. Click the refresh icon to regenerate.
                </p>
              </div>

              <!-- SEO Preview -->
              <div class="pt-4 border-t">
                <Label class="mb-2 block">Search Engine Preview</Label>
                <div class="border rounded-lg p-4 bg-gray-50 dark:bg-gray-800">
                  <div class="text-sm text-blue-600 dark:text-blue-400 mb-1">
                    https://jumia.com/products/{{ form.slug || form.name?.toLowerCase().replace(/\s+/g, '-') || 'product-slug' }}
                  </div>
                  <div class="text-lg text-blue-600 dark:text-blue-400 font-medium mb-1 hover:underline">
                    {{ form.meta_title || form.name || 'Product Title' }}
                  </div>
                  <div class="text-sm text-gray-600 dark:text-gray-400">
                    {{ form.meta_description || form.short_description || 'Product description will appear here...' }}
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>
        </div>

        <!-- Step 6: Review & Submit -->
        <div v-if="currentStep === 6" class="space-y-6">
          <Card>
            <CardHeader>
              <CardTitle>Review & Submit</CardTitle>
              <CardDescription>Review your product details before submission</CardDescription>
            </CardHeader>
            <CardContent class="space-y-6">
              <!-- Product Summary -->
              <div class="border rounded-lg p-6 space-y-6">
                <div class="flex items-start justify-between">
                  <div>
                    <h3 class="text-lg font-semibold mb-2">{{ form.name }}</h3>
                    <div class="flex items-center space-x-3">
                      <Badge :class="form.type === 'variable' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800'">
                        {{ form.type === 'variable' ? 'Variable Product' : 'Simple Product' }}
                      </Badge>
                      <Badge v-if="form.featured" class="bg-yellow-100 text-yellow-800">
                        <i class="bi bi-star-fill mr-1"></i> Featured
                      </Badge>
                    </div>
                  </div>
                  <div class="text-right">
                    <div v-if="form.sale_price && form.sale_price < form.price" class="text-2xl font-bold text-orange-600">
                      ₦{{ parseFloat(form.sale_price).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                    </div>
                    <div v-else class="text-2xl font-bold">
                      ₦{{ parseFloat(form.price).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                    </div>
                    <div v-if="form.sale_price && form.sale_price < form.price" class="text-gray-500 line-through text-sm mt-1">
                      ₦{{ parseFloat(form.price).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                    </div>
                  </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                  <div class="space-y-4">
                    <div>
                      <h4 class="font-medium text-gray-700 dark:text-gray-300 mb-2">Product Details</h4>
                      <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                          <span class="text-gray-500">SKU:</span>
                          <span class="font-medium">{{ form.sku || 'Auto-generated on save' }}</span>
                        </div>
                        <div class="flex justify-between">
                          <span class="text-gray-500">Stock:</span>
                          <span class="font-medium">{{ form.stock_quantity }} units</span>
                        </div>
                        <div class="flex justify-between">
                          <span class="text-gray-500">Reviews:</span>
                          <span class="font-medium">{{ form.allow_reviews ? 'Enabled' : 'Disabled' }}</span>
                        </div>
                        <div v-if="form.weight" class="flex justify-between">
                          <span class="text-gray-500">Weight:</span>
                          <span class="font-medium">{{ parseFloat(form.weight).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }} {{ form.weight_unit }}</span>
                        </div>
                        <div v-if="form.length || form.width || form.height" class="flex justify-between">
                          <span class="text-gray-500">Dimensions:</span>
                          <span class="font-medium">
                            <template v-if="form.length && form.width && form.height">
                              {{ parseFloat(form.length).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }} × {{ parseFloat(form.width).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }} × {{ parseFloat(form.height).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }} {{ form.dimension_unit }}
                            </template>
                            <template v-else>
                              <span v-if="form.length">{{ parseFloat(form.length).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}{{ form.dimension_unit }}</span>
                              <span v-if="form.length && form.width"> × </span>
                              <span v-if="form.width">{{ parseFloat(form.width).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}{{ form.dimension_unit }}</span>
                              <span v-if="(form.length || form.width) && form.height"> × </span>
                              <span v-if="form.height">{{ parseFloat(form.height).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}{{ form.dimension_unit }}</span>
                            </template>
                          </span>
                        </div>
                      </div>
                    </div>

                    <div>
                      <h4 class="font-medium text-gray-700 dark:text-gray-300 mb-2">Categories & Tags</h4>
                      <div class="space-y-2">
                        <div class="flex flex-wrap gap-1">
                          <Badge 
                            v-for="categoryId in form.categories" 
                            :key="categoryId"
                            variant="outline"
                          >
                            {{ getCategoryName(categoryId) }}
                          </Badge>
                        </div>
                        <div class="flex flex-wrap gap-1">
                          <Badge 
                            v-for="tag in form.tags" 
                            :key="tag"
                            variant="secondary"
                            size="sm"
                          >
                            {{ tag }}
                          </Badge>
                        </div>
                      </div>
                    </div>
                  </div>

                  <div class="space-y-4">
                    <div>
                      <h4 class="font-medium text-gray-700 dark:text-gray-300 mb-2">Images</h4>
                      <div class="flex space-x-2">
                        <div 
                          v-for="(image, index) in productImages.slice(0, 3)" 
                          :key="index"
                          class="w-16 h-16 border rounded overflow-hidden"
                        >
                          <img 
                            :src="image.preview || image.url || image" 
                            class="w-full h-full object-cover"
                            alt=""
                          />
                        </div>
                        <div 
                          v-if="productImages.length > 3"
                          class="w-16 h-16 border rounded flex items-center justify-center bg-gray-100"
                        >
                          <span class="text-gray-500 text-sm">+{{ productImages.length - 3 }}</span>
                        </div>
                      </div>
                    </div>

                    <!-- Variations Summary -->
                    <div v-if="form.type === 'variable' && form.variations.length > 0">
                      <h4 class="font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Variations ({{ form.variations.length }})
                      </h4>
                      <div class="space-y-2 max-h-40 overflow-y-auto pr-2">
                        <div 
                          v-for="(variation, index) in form.variations.slice(0, 5)" 
                          :key="index"
                          class="border rounded p-2 text-sm"
                        >
                          <div class="flex justify-between items-center">
                            <div>
                              <span 
                                v-for="(value, key) in variation.attributes" 
                                :key="key"
                                class="mr-2"
                              >
                                {{ key }}: <span class="font-medium">{{ value }}</span>
                              </span>
                            </div>
                            <div class="text-right">
                              <div v-if="variation.sale_price && variation.sale_price < variation.price" class="font-medium text-orange-600">
                                ₦{{ parseFloat(variation.sale_price).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                              </div>
                              <div v-else class="font-medium">
                                ₦{{ parseFloat(variation.price).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                              </div>
                              <div v-if="variation.sale_price && variation.sale_price < variation.price" class="text-xs text-gray-500 line-through">
                                ₦{{ parseFloat(variation.price).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                              </div>
                              <div class="text-xs text-gray-500">{{ variation.stock_quantity }} in stock</div>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Attributes Summary -->
                <div v-if="form.attributes.length > 0">
                  <h4 class="font-medium text-gray-700 dark:text-gray-300 mb-3">Attributes</h4>
                  <div class="space-y-3">
                    <div 
                      v-for="attribute in form.attributes" 
                      :key="attribute.name"
                      class="border rounded p-3"
                    >
                      <div class="flex justify-between items-center mb-2">
                        <span class="font-medium">{{ attribute.name }}</span>
                        <div class="text-xs">
                          <Badge v-if="attribute.used_for_variations" class="bg-green-100 text-green-800 mr-2">
                            Used for variations
                          </Badge>
                          <Badge v-if="attribute.visible" class="bg-blue-100 text-blue-800">
                            Visible
                          </Badge>
                        </div>
                      </div>
                      <div class="flex flex-wrap gap-2">
                        <template v-if="attribute.type === 'color'">
                          <div 
                            v-for="option in attribute.options" 
                            :key="option.name"
                            class="flex items-center space-x-2 p-2 border rounded"
                          >
                            <div 
                              class="w-6 h-6 rounded border"
                              :style="{ backgroundColor: option.color }"
                            ></div>
                            <span class="text-sm">{{ option.name }}</span>
                          </div>
                        </template>
                        <template v-else-if="attribute.type === 'image'">
                          <div 
                            v-for="option in attribute.options" 
                            :key="option.name"
                            class="text-center"
                          >
                            <div class="w-12 h-12 border rounded overflow-hidden mb-1">
                              <img 
                                :src="option.image" 
                                class="w-full h-full object-cover"
                                alt=""
                              />
                            </div>
                            <span class="text-xs">{{ option.name }}</span>
                          </div>
                        </template>
                        <template v-else>
                          <Badge 
                            v-for="option in attribute.options" 
                            :key="option"
                            variant="secondary"
                          >
                            {{ typeof option === 'object' ? option.name : option }}
                          </Badge>
                        </template>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Publish Options -->
              <Card>
                <CardHeader>
                  <CardTitle>Publish Options</CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                  
                  <div class="flex items-center space-x-2">
                    <Checkbox id="notify" v-model:checked="notifySubscribers" />
                    <Label for="notify">Notify subscribers about this product</Label>
                  </div>
                </CardContent>
              </Card>
            </CardContent>
          </Card>
        </div>

        <!-- Navigation Buttons -->
        <div class="flex justify-between pt-6 border-t">
          <Button
            type="button"
            variant="outline"
            @click="prevStep"
            :disabled="currentStep === 1 || form.processing"
            v-if="currentStep > 1"
          >
            <i class="bi bi-chevron-left mr-2"></i>
            Previous
          </Button>
          <div v-else></div> <!-- Empty div for spacing -->
          
          <div class="flex space-x-4">
            <Button
              type="button"
              variant="outline"
              @click="saveDraft"
              :disabled="form.processing"
            >
              <i class="bi bi-save mr-2"></i>
              Save Draft
            </Button>
            
            <Button
              v-if="currentStep < 6"
              type="button"
              @click="nextStep"
              :disabled="!stepValid[currentStep] || form.processing"
              class="bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white shadow-lg hover:shadow-xl transition-all"
            >
              {{ currentStep === 5 ? 'Review & Submit' : 'Next' }}
              <i class="bi bi-chevron-right ml-2"></i>
            </Button>
            
            <Button
              v-if="currentStep === 6"
              type="submit"
              :disabled="form.processing"
              class="bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white shadow-lg hover:shadow-xl transition-all min-w-[180px]"
            >
              <i v-if="form.processing" class="bi bi-arrow-clockwise animate-spin mr-2"></i>
              <i v-else class="bi bi-check-lg mr-2"></i>
              {{ isEditing ? 'Update Product' : 'Create Product' }}
            </Button>
          </div>
        </div>
      </form>
    </div>
  </VendorDashboardLayout>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue'
import { useForm, router, usePage } from '@inertiajs/vue3'
import { QuillEditor } from '@vueup/vue-quill'
import '@vueup/vue-quill/dist/vue-quill.snow.css'
import { toast } from 'vue-sonner'

// UI Components
import VendorDashboardLayout from '@/components/layout/vendor/VendorDashboardLayout.vue'
import Button from '@/components/ui/button.vue'
import Card from '@/components/ui/card.vue'
import CardContent from '@/components/ui/card-content.vue'
import CardDescription from '@/components/ui/card-description.vue'
import CardHeader from '@/components/ui/card-header.vue'
import CardTitle from '@/components/ui/card-title.vue'
import Input from '@/components/ui/input.vue'
import Label from '@/components/ui/label.vue'
import Textarea from '@/components/ui/textarea.vue'
import Checkbox from '@/components/ui/checkbox.vue'
import Badge from '@/components/ui/badge.vue'
import Switch from '@/components/ui/switch.vue'
import { X } from 'lucide-vue-next'

const props = defineProps({
  product: {
    type: Object,
    default: () => ({})
  },
  categories: {
    type: Array,
    default: () => []
  }
})

// Form state
const tagInput = ref('')
const isDragging = ref(false)
const generatingVariations = ref(false)
const notifySubscribers = ref(false)
const dropZone = ref(null)
const fileInput = ref(null)
const draggedImageIndex = ref(null)
const variationFilters = ref({})
const selectedVariations = ref([])
const selectAllVariations = ref(false)
const categorySearchQuery = ref('')
const showCategoryDropdown = ref(false)
const categoryDropdownRef = ref(null)

const isEditing = computed(() => !!props.product?.id)
const page = usePage()

// Steps configuration
const steps = ref([
  { id: 1, name: 'Product Type' },
  { id: 2, name: 'Basic Info' },
  { id: 3, name: '' }, // Name will be set reactively below
  { id: 4, name: 'Media & Categories' },
  { id: 5, name: 'SEO Settings' },
  { id: 6, name: 'Review & Submit' }
])

const currentStep = ref(1)
const stepValid = ref({
  1: false,
  2: false,
  3: false,
  4: false,
  5: false,
  6: false
})
const completedSteps = ref(new Set())

// Quill Editor Options
const editorOptions = ref({
  modules: {
    toolbar: [
      ['bold', 'italic', 'underline', 'strike'],
      ['blockquote', 'code-block'],
      [{ 'header': 1 }, { 'header': 2 }],
      [{ 'list': 'ordered' }, { 'list': 'bullet' }],
      [{ 'script': 'sub' }, { 'script': 'super' }],
      [{ 'indent': '-1' }, { 'indent': '+1' }],
      [{ 'direction': 'rtl' }],
      [{ 'size': ['small', false, 'large', 'huge'] }],
      [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
      [{ 'color': [] }, { 'background': [] }],
      [{ 'font': [] }],
      [{ 'align': [] }],
      ['clean'],
      ['link', 'image', 'video']
    ]
  },
  placeholder: 'Describe your product in detail...',
  theme: 'snow'
})

// Images stored outside useForm to prevent [{}] serialization
// Structure: { file: File, preview: string } for new uploads OR { url: string, isExisting: true } for existing
const productImages = ref([])

// Initialize existing images from props (for editing)
if (props.product?.images && isEditing.value) {
  let imagesArray = props.product.images
  if (typeof imagesArray === 'string') {
    try {
      imagesArray = JSON.parse(imagesArray)
    } catch (e) {
      imagesArray = []
    }
  }
  if (Array.isArray(imagesArray) && imagesArray.length > 0) {
    productImages.value = imagesArray
      .filter(img => img && (typeof img === 'string' || img.url || img.path))
      .map(img => {
        const url = typeof img === 'string' ? img : (img.url || img.path || '')
        return { 
          url: url.startsWith('http') || url.startsWith('/storage/') ? url : `/storage/${url}`,
          isExisting: true 
        }
      })
      .filter(img => img.url)
  }
}

// Initialize form - DO NOT include images here
const form = useForm({
  name: props.product?.name || '',
  slug: props.product?.slug || '',
  description: props.product?.description || '',
  short_description: props.product?.short_description || '',
  type: props.product?.type || 'simple',
  price: props.product?.price ? parseFloat(props.product.price) : 0,
  sale_price: props.product?.sale_price ? parseFloat(props.product.sale_price) : null,
  stock_quantity: props.product?.stock_quantity ? parseInt(props.product.stock_quantity) : 0,
  sku: props.product?.sku || '',
  featured: props.product?.featured || false,
  allow_reviews: props.product?.allow_reviews ?? true,
  // DO NOT include images - it causes [{}] serialization
  categories: props.product?.categories?.map(c => c.category_id || c.id) || [],
  tags: props.product?.tags?.map(t => t.name) || [],
  meta_title: props.product?.meta_title || '',
  meta_description: props.product?.meta_description || '',
  
  // Weight and dimensions
  weight: props.product?.weight ? parseFloat(props.product.weight) : null,
  weight_unit: props.product?.weight_unit || 'kg',
  length: props.product?.length ? parseFloat(props.product.length) : null,
  width: props.product?.width ? parseFloat(props.product.width) : null,
  height: props.product?.height ? parseFloat(props.product.height) : null,
  dimension_unit: props.product?.dimension_unit || 'cm',
  
  // For variable products
  attributes: props.product?.attributes?.map(attr => ({
    name: attr.name,
    type: attr.type || 'select',
    options: attr.options || [],
    optionsInput: '',
    used_for_variations: attr.used_for_variations ?? true,
    visible: attr.visible ?? true
  })) || [],
  
  variations: (() => {
    // Handle variations - check if it's an array or needs to be mapped
    if (!props.product?.variations) return []
    
    // If variations is already an array, use it directly
    if (Array.isArray(props.product.variations)) {
      return props.product.variations.map(variation => ({
        id: variation.id,
        attributes: variation.attributes || {},
        sku: variation.sku || '',
        price: parseFloat(variation.price) || 0,
        sale_price: variation.sale_price ? parseFloat(variation.sale_price) : null,
        stock_quantity: parseInt(variation.stock_quantity) || 0,
        image: variation.image || null
      }))
    }
    
    // If it's a collection or object, try to convert it
    return []
  })()
})

// Computed properties
const attributesForVariations = computed(() => {
  return form.attributes.filter(attr => attr.used_for_variations)
})

const totalPossibleVariations = computed(() => {
  if (attributesForVariations.value.length === 0) return 0
  
  return attributesForVariations.value.reduce((total, attr) => {
    return total * attr.options.length
  }, 1)
})

const canGenerateVariations = computed(() => {
  return attributesForVariations.value.length > 0 &&
         attributesForVariations.value.every(attr => attr.options.length > 0)
})

const filteredVariations = computed(() => {
  if (Object.keys(variationFilters.value).length === 0) {
    return form.variations
  }
  
  return form.variations.filter(variation => {
    return Object.entries(variationFilters.value).every(([key, value]) => {
      if (!value) return true
      return variation.attributes[key] === value
    })
  })
})

// Step validation
const validateStep = (step) => {
  let isValid = false
  
  switch (step) {
    case 1:
      isValid = form.type !== ''
      break
      
    case 2:
      isValid = form.name.trim() !== '' && 
                form.description.trim() !== ''
      break
      
            case 3:
              if (form.type === 'simple') {
                isValid = form.price >= 0 && form.stock_quantity >= 0
              } else if (form.type === 'virtual') {
                // For virtual products, SKU is system-generated and stock is always 0
                isValid = form.price >= 0
              } else {
                // For variable products, SKU is system-generated at product + variation level
                // If variations already exist, allow proceeding (for editing existing products)
                // Otherwise, require at least one attribute with options
                const hasExistingVariations = form.variations.length > 0
                const hasValidAttributes = form.attributes.some(attr => 
                  attr.name.trim() && attr.options.length > 0
                )
                const variationsValid = form.variations.length === 0 || 
                  form.variations.every(v => 
                    v.price >= 0 && 
                    v.stock_quantity >= 0
                  )
                // Allow if variations exist OR if attributes are valid
                isValid = (hasExistingVariations && variationsValid) || (hasValidAttributes && variationsValid)
              }
              break
      
    case 4:
      isValid = productImages.value.length > 0 && form.categories.length > 0
      break
      
    case 5:
      isValid = true // SEO step is optional, always valid
      break
      
    case 6:
      isValid = true // Review step is always valid
      break
  }
  
  stepValid.value[step] = isValid
  return isValid
}

// Navigation methods
const nextStep = async () => {
  if (validateStep(currentStep.value)) {
    completedSteps.value.add(currentStep.value)
    if (currentStep.value < steps.value.length) {
      currentStep.value++
      await nextTick()
      validateStep(currentStep.value)
    }
  }
}

const prevStep = () => {
  if (currentStep.value > 1) {
    currentStep.value--
  }
}

const goToStep = (step) => {
  // Can only go to completed steps or next logical step
  if (step <= currentStep.value || completedSteps.value.has(step - 1)) {
    currentStep.value = step
    // Validate the step when navigating to it
    nextTick(() => {
      validateStep(step)
    })
  }
}

const selectProductType = (type) => {
  form.type = type
  // Update step names based on product type
  steps.value[2].name = type === 'variable' ? 'Attributes & Variations' : 'Pricing'
  // Set stock_quantity to 0 for virtual products
  if (type === 'virtual') {
    form.stock_quantity = 0
  }
  validateStep(1)
}

const getStepStatus = (step) => {
  if (completedSteps.value.has(step)) {
    return {
      completed: true,
      bgClass: 'bg-jumia-yellow',
      borderClass: 'border-jumia-yellow',
      textClass: 'text-black'
    }
  } else if (step === currentStep.value) {
    return {
      completed: false,
      bgClass: 'bg-white dark:bg-gray-800',
      borderClass: 'border-jumia-yellow',
      textClass: 'text-jumia-yellow'
    }
  } else if (step < currentStep.value) {
    return {
      completed: false,
      bgClass: 'bg-gray-100 dark:bg-gray-700',
      borderClass: 'border-gray-300 dark:border-gray-600',
      textClass: 'text-gray-600 dark:text-gray-300'
    }
  } else {
    return {
      completed: false,
      bgClass: 'bg-white dark:bg-gray-800',
      borderClass: 'border-gray-300 dark:border-gray-600',
      textClass: 'text-gray-400 dark:text-gray-500'
    }
  }
}

// Category/Tag methods
const toggleCategory = (categoryId) => {
  const index = form.categories.indexOf(categoryId)
  if (index > -1) {
    form.categories.splice(index, 1)
  } else {
    form.categories.push(categoryId)
  }
  // Validate step 4 when categories change
  if (currentStep.value === 4) {
    validateStep(4)
  }
}

const removeCategory = (categoryId) => {
  const index = form.categories.indexOf(categoryId)
  if (index > -1) {
    form.categories.splice(index, 1)
    // Validate step 4 when categories change
    if (currentStep.value === 4) {
      validateStep(4)
    }
  }
}

const getCategoryName = (categoryId) => {
  // Search in all categories and subcategories
  for (const category of props.categories || []) {
    if (category.id === categoryId) {
      return category.name
    }
    if (category.children) {
      const subcategory = category.children.find(sub => sub.id === categoryId)
      if (subcategory) {
        return `${category.name} > ${subcategory.name}`
      }
    }
  }
  return 'Unknown'
}

// Filter categories and subcategories while maintaining tree structure
const filteredCategoriesTree = computed(() => {
  if (!categorySearchQuery.value.trim()) {
    // Show all categories with their subcategories
    return props.categories || []
  }
  
  const query = categorySearchQuery.value.toLowerCase().trim()
  
  // Filter and maintain tree structure
  return (props.categories || []).map(category => {
    const categoryMatches = category.name.toLowerCase().includes(query)
    const subcategories = (category.children || []).filter(sub => 
      sub.name.toLowerCase().includes(query)
    )
    
    // Include category if it matches or has matching subcategories
    if (categoryMatches || subcategories.length > 0) {
      return {
        ...category,
        children: categoryMatches ? category.children : subcategories
      }
    }
    return null
  }).filter(Boolean)
})

// Close dropdown when clicking outside
const handleClickOutside = (event) => {
  if (categoryDropdownRef.value && !categoryDropdownRef.value.contains(event.target)) {
    showCategoryDropdown.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
})

const handleTagInput = (e) => {
  if (e.key === 'Enter' || e.key === ',') {
    e.preventDefault()
    addTagFromInput()
  }
}

const addTagFromInput = () => {
  if (tagInput.value.trim()) {
    const tags = tagInput.value
      .split(',')
      .map(tag => tag.trim())
      .filter(tag => tag && !form.tags.includes(tag))
    
    form.tags = [...form.tags, ...tags]
    tagInput.value = ''
  }
}

const removeTag = (tag) => {
  form.tags = form.tags.filter(t => t !== tag)
}

// Image handling methods
const handleDragOver = (e) => {
  e.preventDefault()
  isDragging.value = true
}

const handleDragLeave = (e) => {
  e.preventDefault()
  isDragging.value = false
}

const handleDrop = (e) => {
  e.preventDefault()
  isDragging.value = false
  const files = Array.from(e.dataTransfer.files)
  handleFiles(files)
}

const handleFileSelect = (e) => {
  const files = Array.from(e.target.files)
  if (files.length > 0) {
    handleFiles(files)
  }
  // Reset input to allow selecting the same file again
  if (e.target) {
    e.target.value = ''
  }
}

const handleAddMoreImages = () => {
  if (fileInput.value) {
    fileInput.value.click()
  }
}

const handleFiles = (files) => {
  const maxSize = 500 * 1024 // 500KB in bytes
  const maxSizeFormatted = '500KB'
  
  files.forEach(file => {
    if (!file.type.startsWith('image/')) {
      toast.error(`${file.name} is not an image file`, {
        description: 'Please select a valid image file (JPG, PNG, WEBP).',
        duration: 4000,
      })
      return
    }
    
    // Validate file size - 500KB maximum
    if (file.size > maxSize) {
      const fileSizeFormatted = (file.size / 1024).toFixed(2) + 'KB'
      toast.error(`${file.name} exceeds size limit`, {
        description: `File size is ${fileSizeFormatted}. Maximum allowed size is ${maxSizeFormatted}.`,
        duration: 5000,
      })
      return
    }
    
    // Create preview URL
    const preview = URL.createObjectURL(file)
    
    // Add new file upload - store File object and preview URL
    productImages.value.push({
      file: file, // Store the actual File object for upload
      preview: preview, // Preview URL for display
      isExisting: false,
      validated: true // Mark as validated
    })
    
    validateStep(4)
  })
}

const onDragStart = (index) => {
  draggedImageIndex.value = index
}

const onDrop = (dropIndex) => {
  if (draggedImageIndex.value !== null && draggedImageIndex.value !== dropIndex) {
    const draggedImage = productImages.value[draggedImageIndex.value]
    productImages.value.splice(draggedImageIndex.value, 1)
    productImages.value.splice(dropIndex, 0, draggedImage)
    draggedImageIndex.value = null
  }
}

const getImageSrc = (image) => {
  if (!image) return '/placeholder-image.jpg'
  
  // For new uploads with preview
  if (image.preview && !image.isExisting) {
    return image.preview
  }
  
  // For existing images with URL
  if (image.url) {
    return image.url
  }
  
  // Fallback for string URLs
  if (typeof image === 'string') {
    return image.startsWith('http') || image.startsWith('/storage/') ? image : `/storage/${image}`
  }
  
  return '/placeholder-image.jpg'
}

const handleImageError = (event, index) => {
  console.error('Image failed to load:', productImages.value[index])
  event.target.src = '/placeholder-image.jpg'
}

const removeImage = (index) => {
  const image = productImages.value[index]
  
  // Revoke object URL to free memory if it's a preview
  if (image && image.preview && !image.isExisting) {
    URL.revokeObjectURL(image.preview)
  }
  
  productImages.value.splice(index, 1)
  validateStep(4)
}

const setFeaturedImage = (index) => {
  const [featuredImage] = productImages.value.splice(index, 1)
  productImages.value.unshift(featuredImage)
}

// Attribute methods
const addAttribute = () => {
  form.attributes.push({
    name: '',
    type: 'select',
    options: [],
    optionsInput: '',
    used_for_variations: true,
    visible: true
  })
  validateStep(3)
}

const removeAttribute = (index) => {
  const attributeName = form.attributes[index].name
  form.attributes.splice(index, 1)
  
  // Remove this attribute from all variations
  form.variations.forEach(variation => {
    delete variation.attributes[attributeName]
  })
  
  // Remove from filters
  delete variationFilters.value[attributeName]
  
  validateStep(3)
}

const handleAttributeTypeChange = (index) => {
  const attribute = form.attributes[index]
  // Clear options when changing type to avoid data format conflicts
  if (attribute.type === 'color') {
    // Don't add default colors - let user add them
    if (attribute.options.length > 0 && typeof attribute.options[0] !== 'object') {
      // Convert string options to color format
      attribute.options = attribute.options.map(opt => ({
        name: typeof opt === 'string' ? opt : opt.name,
        color: typeof opt === 'object' && opt.color ? opt.color : '#cccccc'
      }))
    }
  } else if (attribute.type === 'image') {
    // Convert existing options to image format if needed
    if (attribute.options.length > 0 && typeof attribute.options[0] !== 'object') {
      attribute.options = attribute.options.map(opt => ({
        name: typeof opt === 'string' ? opt : opt.name,
        image: typeof opt === 'object' && opt.image ? opt.image : '/placeholder-image.jpg'
      }))
    }
  } else if (attribute.type === 'select' || attribute.type === 'text') {
    // Convert object options back to strings if needed
    if (attribute.options.length > 0 && typeof attribute.options[0] === 'object') {
      attribute.options = attribute.options.map(opt => 
        typeof opt === 'object' ? opt.name : opt
      )
    }
  }
  validateStep(3)
}

const getOptionsPlaceholder = (type) => {
  switch (type) {
    case 'color': return 'Add color name and pick color'
    case 'image': return 'Upload image and add name'
    case 'select': return 'e.g., Small, Medium, Large'
    case 'text': return 'e.g., Custom text options'
    default: return 'Add options (comma-separated)'
  }
}

const addColorOption = (attrIndex) => {
  const newColor = {
    name: '',
    color: '#cccccc'
  }
  form.attributes[attrIndex].options.push(newColor)
  validateStep(3)
  
  // Focus on the name input after adding
  nextTick(() => {
    const inputs = document.querySelectorAll(`input[type="text"][v-model*="option.name"]`)
    if (inputs.length > 0) {
      inputs[inputs.length - 1]?.focus()
    }
  })
}

const addAttributeOptions = (attrIndex) => {
  const attribute = form.attributes[attrIndex]
  if (attribute.optionsInput.trim()) {
    if (attribute.type === 'select' || attribute.type === 'text') {
      const options = attribute.optionsInput
        .split(',')
        .map(opt => opt.trim())
        .filter(opt => opt)
      
      options.forEach(option => {
        if (!attribute.options.includes(option)) {
          attribute.options.push(option)
        }
      })
    }
    attribute.optionsInput = ''
    validateStep(3)
  }
}

const removeAttributeOption = (attrIndex, optIndex) => {
  const option = form.attributes[attrIndex].options[optIndex]
  const optionName = typeof option === 'object' ? option.name : option
  
  // Remove this option from all variations
  form.variations = form.variations.filter(variation => {
    const attributeName = form.attributes[attrIndex].name
    return variation.attributes[attributeName] !== optionName
  })
  
  form.attributes[attrIndex].options.splice(optIndex, 1)
  validateStep(3)
}

const openImageUpload = (attrIndex) => {
  // This would open a file upload dialog for image swatches
  console.log('Open image upload for attribute', attrIndex)
}

const getColorValue = (attributeName, optionName) => {
  const attribute = form.attributes.find(attr => attr.name === attributeName)
  if (!attribute || attribute.type !== 'color') return '#cccccc'
  
  const option = attribute.options.find(opt => opt.name === optionName)
  return option ? option.color : '#cccccc'
}

const getImageValue = (attributeName, optionName) => {
  const attribute = form.attributes.find(attr => attr.name === attributeName)
  if (!attribute || attribute.type !== 'image') return '/placeholder-image.jpg'
  
  const option = attribute.options.find(opt => opt.name === optionName)
  return option ? option.image : '/placeholder-image.jpg'
}

// Variation methods
const generateVariations = () => {
  if (attributesForVariations.value.length === 0) {
    alert('Please add at least one attribute with options and mark it for variations.')
    return
  }
  
  // Validate all attributes have options
  const attributesWithoutOptions = attributesForVariations.value.filter(attr => 
    !attr.options || attr.options.length === 0
  )
  
  if (attributesWithoutOptions.length > 0) {
    alert(`Please add options to the following attributes: ${attributesWithoutOptions.map(a => a.name).join(', ')}`)
    return
  }
  
  generatingVariations.value = true
  
  // Generate all combinations
  const combinations = []
  
  const generateCombinations = (current, index) => {
    if (index === attributesForVariations.value.length) {
      if (Object.keys(current).length > 0) {
        combinations.push({...current})
      }
      return
    }
    
    const attribute = attributesForVariations.value[index]
    
    // Handle different option formats
    for (const option of attribute.options) {
      let optionName = ''
      
      if (typeof option === 'object' && option !== null) {
        // Object format (for color, image types)
        optionName = option.name || option.value || String(option)
      } else {
        // String format (for select, text types)
        optionName = String(option)
      }
      
      if (optionName) {
        current[attribute.name] = optionName
        generateCombinations({...current}, index + 1)
      }
    }
  }
  
  generateCombinations({}, 0)
  
  if (combinations.length === 0) {
    alert('No variations could be generated. Please ensure all attributes have valid options.')
    generatingVariations.value = false
    return
  }
  
  // Create variations from combinations
  const newVariations = []
  
  combinations.forEach((attributes, index) => {
    // Check if this variation already exists
    const existingVariation = form.variations.find(v => {
      const vAttrs = v.attributes || {}
      return Object.keys(attributes).every(key => vAttrs[key] === attributes[key])
    })
    
    if (existingVariation) {
      newVariations.push(existingVariation)
      return
    }
    
    newVariations.push({
      attributes: {...attributes},
      sku: '',
      price: form.price || 0,
      sale_price: null,
      stock_quantity: 0,
      image: null
    })
  })
  
  form.variations = newVariations
  generatingVariations.value = false
  validateStep(3)
  
  if (newVariations.length > 0) {
    console.log(`Generated ${newVariations.length} variations`)
  }
}

const filterVariations = () => {
  // Filtering is handled by computed property
}

const clearFilters = () => {
  variationFilters.value = {}
}

const removeVariation = (index) => {
  form.variations.splice(index, 1)
  validateStep(3)
}

const duplicateVariation = (index) => {
  const variation = { ...form.variations[index] }
  variation.sku = ''
  form.variations.push(variation)
  validateStep(3)
}

const removeVariationImage = (index) => {
  form.variations[index].image = null
  form.variations[index].image_file = null
  validateStep(3)
}

const openVariationImageUpload = (index, event) => {
  // Prevent any form submission
  if (event) {
    event.preventDefault()
    event.stopPropagation()
  }
  
  // Create a hidden file input element
  const input = document.createElement('input')
  input.type = 'file'
  input.accept = 'image/*'
  input.style.display = 'none'
  input.style.position = 'absolute'
  input.style.left = '-9999px'
  
  // Append to body to ensure it works properly
  document.body.appendChild(input)
  
  input.onchange = (event) => {
    const file = event.target.files[0]
    if (!file) {
      document.body.removeChild(input)
      return
    }
    
    // Validate file type
    if (!file.type.startsWith('image/')) {
      alert(`${file.name} is not an image file`)
      document.body.removeChild(input)
      return
    }
    
    // Validate file size (5MB limit)
    if (file.size > 5 * 1024 * 1024) {
      alert(`${file.name} exceeds 5MB size limit`)
      document.body.removeChild(input)
      return
    }
    
    // Read file and create preview
    const reader = new FileReader()
    reader.onload = (e) => {
      // Store both the file (for upload) and the data URL (for preview)
      if (!form.variations[index]) {
        document.body.removeChild(input)
        return
      }
      
      form.variations[index].image = e.target.result
      form.variations[index].image_file = file
      validateStep(3)
      
      // Clean up after a delay to ensure file is processed
      setTimeout(() => {
        if (document.body.contains(input)) {
          document.body.removeChild(input)
        }
      }, 100)
    }
    reader.onerror = () => {
      alert('Error reading image file')
      if (document.body.contains(input)) {
        document.body.removeChild(input)
      }
    }
    reader.readAsDataURL(file)
  }
  
  // Handle cancellation
  input.oncancel = () => {
    setTimeout(() => {
      if (document.body.contains(input)) {
        document.body.removeChild(input)
      }
    }, 100)
  }
  
  // Trigger file input
  input.click()
}

// Bulk variation operations
const toggleSelectAllVariations = (checked) => {
  if (checked) {
    selectedVariations.value = [...filteredVariations.value.map((_, i) => i)]
  } else {
    selectedVariations.value = []
  }
}

const bulkEditVariations = () => {
  // Open bulk edit modal
  console.log('Bulk edit variations', selectedVariations.value)
}

const bulkDeleteVariations = () => {
  if (confirm(`Are you sure you want to delete ${selectedVariations.value.length} variation(s)?`)) {
    // Remove in reverse order to maintain indices
    selectedVariations.value.sort((a, b) => b - a).forEach(index => {
      form.variations.splice(index, 1)
    })
    selectedVariations.value = []
    selectAllVariations.value = false
    validateStep(3)
  }
}

const exportVariations = () => {
  const headers = [...attributesForVariations.value.map(attr => attr.name), 'SKU', 'Price', 'Sale Price', 'Stock']
  const csvContent = [
    headers.join(','),
    ...form.variations.map(v => [
      ...attributesForVariations.value.map(attr => v.attributes[attr.name]),
      v.sku,
      v.price,
      v.sale_price || '',
      v.stock_quantity
    ].join(','))
  ].join('\n')
  
  const blob = new Blob([csvContent], { type: 'text/csv' })
  const url = window.URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = `variations-${form.sku || 'product'}.csv`
  a.click()
}

// Form submission
const saveDraft = () => {
  handleSubmit()
}

const handleSubmit = () => {
  // Debug: Log form data before submission
  console.log('Form data before submit:', {
    name: form.name,
    type: form.type,
    price: form.price,
    sku: form.sku,
    stock_quantity: form.stock_quantity,
    hasImages: productImages.length > 0,
    hasVariations: form.variations.length > 0
  })
  
  // Ensure all required fields are present and properly typed
  if (!form.name || form.name.trim() === '') {
    alert('Product name is required')
    return
  }
  if (!form.type) {
    alert('Product type is required')
    return
  }
  
  // Ensure price is a number
  form.price = parseFloat(form.price) || 0
  if (form.price < 0) {
    alert('Product price must be 0 or greater')
    return
  }
  
  // Ensure sale_price is a number or null
  if (form.sale_price !== null && form.sale_price !== undefined && form.sale_price !== '') {
    form.sale_price = parseFloat(form.sale_price)
    if (form.sale_price < 0) {
      form.sale_price = null
    }
  } else {
    form.sale_price = null
  }
  
  // Ensure stock_quantity is an integer
  // For variable/virtual products, stock_quantity can be 0 (stock managed at variation level for variable, not needed for virtual)
  if (form.type === 'virtual') {
    form.stock_quantity = 0
  } else if (form.type === 'variable') {
    form.stock_quantity = parseInt(form.stock_quantity) || 0
  } else {
    form.stock_quantity = parseInt(form.stock_quantity) || 0
    if (form.stock_quantity < 0) {
      alert('Stock quantity must be 0 or greater')
      return
    }
  }
  
  // Ensure SKU is a string (auto-generated by backend)
  form.sku = String(form.sku || '')
  
  // Ensure price is properly formatted
  if (form.price === null || form.price === undefined || form.price === '') {
    form.price = 0
  }
  
  // Ensure stock_quantity is properly set for simple products
  if (form.type === 'simple' && (form.stock_quantity === null || form.stock_quantity === undefined || form.stock_quantity === '')) {
    form.stock_quantity = 0
  }
  
  // productImages is already a ref, no need to check here
  
  // Ensure categories array is properly formatted
  if (!Array.isArray(form.categories)) {
    form.categories = []
  }
  
  // Ensure tags array is properly formatted
  if (!Array.isArray(form.tags)) {
    form.tags = []
  }
  
  // Ensure attributes array is properly formatted for variable products
  if (form.type === 'variable' && !Array.isArray(form.attributes)) {
    form.attributes = []
  }
  
  // Ensure variations array is properly formatted for variable products
  if (form.type === 'variable' && !Array.isArray(form.variations)) {
    form.variations = []
  }
  
  // Process productImages (NOT form.images) to extract File objects or URLs
  const imagesToSubmit = productImages.value
    .map(img => {
      // img is an object with { url, file, isExisting }
      if (img && typeof img === 'object' && img.file instanceof File) {
        return img.file // Extract File object
      } else if (img instanceof File) {
        return img // Already a File object (shouldn't happen)
      } else if (typeof img === 'string' && (img.startsWith('/storage/') || img.startsWith('http'))) {
        return img // Existing image URL
      } else if (img && typeof img === 'object' && img.url && img.isExisting) {
        return img.url // Existing image URL stored as object
      }
      return null
    })
    .filter(img => img !== null) // Remove null entries
  
  // Ensure attributes options are properly formatted
  const attributesToSubmit = form.attributes.map(attr => ({
    name: attr.name,
    type: attr.type,
    options: attr.options.map(opt => {
      if (typeof opt === 'object' && opt !== null) {
        return opt // Keep object format for color/image
      }
      return opt // Keep string format for select/text
    }),
    used_for_variations: attr.used_for_variations,
    visible: attr.visible
  }))
  
  // Ensure variations attributes are objects and have required fields
  const variationsToSubmit = form.variations.map(v => {
    const variation = {
      ...v,
      attributes: v.attributes || {},
      sku: v.sku || '',
      price: v.price || form.price || 0,
      stock_quantity: v.stock_quantity || 0
    }
    
    // Handle variation image files
    // If there's a new file, send the file object
    // Otherwise, keep the existing image URL
    if (v.image_file) {
      variation.image = v.image_file // File object for upload
    } else if (v.image && typeof v.image === 'string') {
      variation.image = v.image // Keep existing URL
    }
    
    return variation
  })
  
  // Images are handled separately in transform() - skip here
  
  // CRITICAL: Ensure all required fields are explicitly set before submission
  // When using forceFormData, Inertia needs all fields to be present
  // Get current values to ensure we don't lose any data
  const currentName = String(form.name || '').trim()
  const currentType = String(form.type || 'simple')
  const currentPrice = parseFloat(form.price) || 0
  
  // Validate required fields before proceeding (these are always required)
  if (!currentName) {
    toast.error('Product name is required')
    return
  }
  if (!currentType) {
    toast.error('Product type is required')
    return
  }
  if (currentPrice === null || currentPrice === undefined || (currentPrice === 0 && form.price !== 0)) {
    toast.error('Product price is required')
    return
  }
  
  // Validate that at least one image is uploaded for new products
  if (!isEditing.value && productImages.value.length === 0) {
    toast.error('At least one product image is required', {
      description: 'Please upload at least one image before creating the product.',
      duration: 5000,
    })
    // Navigate to step 4 (Media & Categories) if not already there
    if (currentStep.value !== 4) {
      currentStep.value = 4
      window.scrollTo({ top: 0, behavior: 'smooth' })
    }
    return
  }
  
  // Validate all images meet size requirements (500KB max) before submission
  if (!isEditing.value) {
    const maxSize = 500 * 1024 // 500KB in bytes
    const invalidImages = []
    
    productImages.value.forEach((img, index) => {
      if (!img.isExisting && img.file instanceof File) {
        if (img.file.size > maxSize) {
          invalidImages.push({
            name: img.file.name,
            size: (img.file.size / 1024).toFixed(2) + 'KB',
            index: index
          })
        }
      }
    })
    
    if (invalidImages.length > 0) {
      const imageList = invalidImages.map(img => `${img.name} (${img.size})`).join(', ')
      toast.error('Some images exceed the size limit', {
        description: `The following images exceed 500KB: ${imageList}. Please remove or compress them before creating the product.`,
        duration: 7000,
      })
      // Navigate to step 4 (Media & Categories) if not already there
      if (currentStep.value !== 4) {
        currentStep.value = 4
        window.scrollTo({ top: 0, behavior: 'smooth' })
      }
      return
    }
  }
  
  // SKU is auto-generated by the backend
  let currentSku = String(form.sku || '').trim()
  
  // Handle stock_quantity based on product type
  let currentStockQuantity = parseInt(form.stock_quantity) || 0
  if (currentType === 'simple') {
    if (currentStockQuantity === 0 && form.stock_quantity !== 0) {
      toast.error('Stock quantity is required for simple products')
      return
    }
  } else if (currentType === 'virtual') {
    // Virtual products always have stock_quantity = 0
    currentStockQuantity = 0
  } else if (currentType === 'variable') {
    // Variable products can have 0 stock (managed at variation level)
    currentStockQuantity = currentStockQuantity || 0
  }
  
  // Explicitly set all fields to ensure they're included in FormData
  // For virtual products, ensure optional fields are properly handled
  form.name = currentName
  form.type = currentType
  form.price = currentPrice
  
  // SKU is auto-generated by backend for all product types
  form.sku = currentSku || ''
  
  // For virtual products, stock_quantity is always 0
  // For variable products, it can be 0 (stock managed at variation level)
  // For simple products, it's required
  if (currentType === 'virtual') {
    form.stock_quantity = 0 // Always 0 for virtual - send as integer, not string
  } else if (currentType === 'variable') {
    form.stock_quantity = currentStockQuantity || 0 // Can be 0 for variable
  } else {
    form.stock_quantity = currentStockQuantity // Required for simple
  }
  
  // Ensure these are numbers, not strings (important for FormData)
  form.price = Number(form.price)
  form.stock_quantity = Number(form.stock_quantity)
  if (form.sale_price !== null && form.sale_price !== undefined) {
    form.sale_price = Number(form.sale_price)
  }
  
  form.slug = form.slug ? String(form.slug).trim() : ''
  form.description = form.description || ''
  form.short_description = form.short_description || ''
  form.sale_price = form.sale_price ? parseFloat(form.sale_price) : null
  form.featured = form.featured || false
  form.allow_reviews = form.allow_reviews ?? true
  form.meta_title = form.meta_title || ''
  form.meta_description = form.meta_description || ''
  // DO NOT assign to form.images - it causes [{}] serialization
  form.categories = Array.isArray(form.categories) ? form.categories : []
  form.tags = Array.isArray(form.tags) ? form.tags : []
  form.attributes = attributesToSubmit
  form.variations = variationsToSubmit
  
  // Additional fields - ensure they exist in form object
  form.is_digital = form.is_digital || false
  form.download_limit = form.download_limit || null
  form.weight = form.weight ? parseFloat(form.weight) : null
  form.weight_unit = form.weight_unit || null
  form.length = form.length ? parseFloat(form.length) : null
  form.width = form.width ? parseFloat(form.width) : null
  form.height = form.height ? parseFloat(form.height) : null
  form.dimension_unit = form.dimension_unit || null
  
  // CRITICAL: When using forceFormData, we need to ensure all fields are explicitly set
  // Use form.transform() to ensure all data is included in FormData
  const submitData = {
    name: String(form.name || '').trim(),
    type: String(form.type || 'simple'),
    price: Number(form.price) || 0,
    sku: String(form.sku || '').trim(),
    stock_quantity: Number(form.stock_quantity) || 0,
    slug: form.slug ? String(form.slug).trim() : '',
    description: form.description || '',
    short_description: form.short_description || '',
    sale_price: form.sale_price ? Number(form.sale_price) : null,
    featured: form.featured || false,
    allow_reviews: form.allow_reviews ?? true,
    meta_title: form.meta_title || '',
    meta_description: form.meta_description || '',
    // DO NOT include images - handled separately in transform
    categories: form.categories || [],
    tags: form.tags || [],
    attributes: form.attributes || [],
    variations: form.variations || [],
    is_digital: form.is_digital || false,
    download_limit: form.download_limit || null,
    weight: form.weight ? Number(form.weight) : null,
    weight_unit: form.weight_unit || null,
    length: form.length ? Number(form.length) : null,
    width: form.width ? Number(form.width) : null,
    height: form.height ? Number(form.height) : null,
    dimension_unit: form.dimension_unit || null,
  }
  
  // Update form with all data to ensure it's included (EXCEPT images)
  Object.keys(submitData).forEach(key => {
    if (key !== 'images') {
    form[key] = submitData[key]
    }
  })
  
  // Debug: Log form data before submission
  console.log('Submitting form with data:', {
    name: form.name,
    type: form.type,
    price: form.price,
    sku: form.sku,
    stock_quantity: form.stock_quantity,
    images_count: productImages.value.length,
    isEditing: isEditing.value,
    formDataKeys: Object.keys(form.data()),
    formDataValues: {
      name: form.data().name,
      type: form.data().type,
      price: form.data().price
    }
  })
  
  if (isEditing.value) {
    const productId = props.product?.id
    if (!productId) {
      console.error('Product ID not found:', props.product)
      toast.error('Error: Product ID not found. Please refresh the page and try again.')
      return
    }
    
    // CRITICAL: When using forceFormData with PUT, use POST with _method override
    // This ensures Laravel can properly parse the FormData
    // Ensure all required fields are explicitly set
    // IMPORTANT: Preserve the original product type, don't default to 'simple' if editing
    const productType = form.type || (isEditing.value ? props.product?.type : null) || 'simple'
    form.name = String(form.name || '').trim()
    form.type = String(productType) // Use preserved type
    form.price = String(Number(form.price) || 0) // Convert to string for FormData
    form.sku = String(form.sku || '').trim()
    form.stock_quantity = String(Number(form.stock_quantity) || 0)
    form.slug = form.slug ? String(form.slug).trim() : ''
    form.description = form.description || ''
    form.short_description = form.short_description || ''
    form.sale_price = form.sale_price ? String(Number(form.sale_price)) : ''
    form.featured = form.featured ? '1' : '0'
    form.allow_reviews = form.allow_reviews !== false ? '1' : '0'
    form.meta_title = form.meta_title || ''
    form.meta_description = form.meta_description || ''
    // DO NOT assign to form.images - use productImages instead
    form.categories = form.categories || []
    form.tags = form.tags || []
    form.attributes = form.attributes || []
    form.variations = form.variations || []
    
    // Process images - SIMPLE AND CLEAN
    // Separate new File uploads from existing image URLs
    const imageFiles = []
    const imageUrls = []
    
    // COMPLETELY REWRITTEN: Process productImages (NOT form.images)
    // Extract File objects and existing URLs separately
    productImages.value.forEach(img => {
      if (img && typeof img === 'object') {
        if (img.file instanceof File) {
          // New file upload - extract File object
          imageFiles.push(img.file)
        } else if (img.url && img.isExisting) {
          // Existing image URL
          imageUrls.push(img.url)
        }
      }
    })
    
    // Use POST with _method: 'PUT' for Laravel method spoofing
    form.transform((data) => {
      // CRITICAL: Explicitly exclude images from data spread to prevent [{}]
      const { images, ...cleanData } = data
      
      const transformed = {
        ...cleanData, // Images explicitly excluded
        type: String(form.type),
        _method: 'PUT'
      }
      
      // Send existing image URLs as JSON string (ONLY if we have URLs)
      if (imageUrls.length > 0) {
        transformed.existing_images = JSON.stringify(imageUrls)
      }
      
      // Add new file uploads (ONLY if we have File objects)
      if (imageFiles.length > 0) {
        transformed.images = imageFiles // ONLY File objects
      }
      
      return transformed
    }).post(`/vendor/products/${productId}`, {
      preserveScroll: true,
      forceFormData: true,
      onSuccess: () => {
        toast.success('Product updated successfully!')
        router.visit('/vendor/products')
      },
      onError: (errors) => {
        console.error('Validation errors:', errors)
        console.error('Form data that was sent:', {
          name: form.name,
          type: form.type,
          price: form.price,
          sku: form.sku,
          stock_quantity: form.stock_quantity,
          formDataKeys: Object.keys(form.data()),
          formDataValues: form.data()
        })
        // Scroll to top to show errors
        window.scrollTo({ top: 0, behavior: 'smooth' })
        toast.error('Please fix the errors and try again.')
      }
    })
  } else {
    // Use transform to ensure all data is included in FormData
    form.transform((data) => {
      // CRITICAL: Explicitly exclude images from data spread to prevent [{}]
      const { images: _images, ...cleanData } = data
      
      // Ensure all required fields are present and properly formatted
      const transformed = {
        ...cleanData, // Images explicitly excluded
        name: String(data.name || form.name || '').trim(),
        type: String(data.type || form.type || 'simple'),
        price: Number(data.price || form.price || 0),
        sku: String(data.sku || form.sku || '').trim(),
        stock_quantity: Number(data.stock_quantity || form.stock_quantity || 0),
        slug: data.slug || form.slug || '',
        description: data.description || form.description || '',
        short_description: data.short_description || form.short_description || '',
        sale_price: data.sale_price !== undefined ? (data.sale_price ? Number(data.sale_price) : null) : (form.sale_price ? Number(form.sale_price) : null),
        featured: data.featured !== undefined ? Boolean(data.featured) : Boolean(form.featured),
        allow_reviews: data.allow_reviews !== undefined ? Boolean(data.allow_reviews) : Boolean(form.allow_reviews),
        meta_title: data.meta_title || form.meta_title || '',
        meta_description: data.meta_description || form.meta_description || '',
        // DO NOT include images - handled separately below
        categories: data.categories || form.categories || [],
        tags: data.tags || form.tags || [],
        attributes: data.attributes || form.attributes || [],
        variations: data.variations || form.variations || [],
      }
      
      // Include additional fields if they exist
      if (data.is_digital !== undefined || form.is_digital !== undefined) {
        transformed.is_digital = Boolean(data.is_digital || form.is_digital)
      }
      if (data.download_limit !== undefined || form.download_limit !== undefined) {
        transformed.download_limit = data.download_limit || form.download_limit || null
      }
      
      // Process productImages for create - extract ONLY File objects
      const imageFiles = []
      productImages.value.forEach(img => {
        if (img && typeof img === 'object') {
          // For new uploads, extract the File object
          if (img.file instanceof File) {
            imageFiles.push(img.file)
          }
          // Skip existing images (they have isExisting: true and no file property)
        }
      })
      
      // Remove images from transformed data first
      delete transformed.images
      
      // Add File objects (validation already done earlier in handleSubmit)
      if (imageFiles.length > 0) {
        transformed.images = imageFiles
        console.log('Sending images to backend:', imageFiles.length, 'files')
      } else {
        // This should never happen due to early validation, but log if it does
        console.error('No image files found - this should have been caught by validation')
      }
      
      return transformed
    }).post('/vendor/products', {
      preserveScroll: true,
      forceFormData: true,
      onSuccess: () => {
        toast.success('Product created successfully!')
        router.visit('/vendor/products')
      },
      onError: (errors) => {
        console.error('Validation errors:', errors)
        console.error('Form data that was sent:', form.data())
        // Scroll to top to show errors
        window.scrollTo({ top: 0, behavior: 'smooth' })
        toast.error('Please fix the errors and try again.')
      }
    })
  }
}

// Initialize
onMounted(() => {
  // Validate initial step
  validateStep(currentStep.value)
  
  // Handle flash messages
  if (page.props.flash?.success) {
    toast.success(page.props.flash.success)
  }
  if (page.props.flash?.error) {
    toast.error(page.props.flash.error)
  }
  
  steps.value[2].name = form.type === 'variable' ? 'Attributes & Variations' : 'Pricing'
  
  // Auto-generate slug and meta title if not set (will be triggered when reaching step 5)
  
  validateStep(1)
  
  // If editing and product has variations, validate step 3
  if (isEditing.value && form.type === 'variable') {
    if (form.variations.length > 0) {
      validateStep(3)
    }
  }
})

// Watch for product type changes
watch(() => form.type, (newType) => {
  steps.value[2].name = newType === 'variable' ? 'Attributes & Variations' : 'Pricing'
})

// Watch productImages to auto-validate step 4 when images change
watch(() => productImages.value.length, () => {
  if (currentStep.value === 4) {
    validateStep(4)
  }
})

// Cleanup object URLs on unmount to prevent memory leaks
onUnmounted(() => {
  productImages.value.forEach(img => {
    if (img && img.preview && !img.isExisting) {
      URL.revokeObjectURL(img.preview)
    }
  })
})

// Helper function to generate slug from name
const generateSlugFromName = () => {
  if (form.name && form.name.trim()) {
    form.slug = form.name.toLowerCase()
      .replace(/[^a-z0-9\s-]+/g, '') // Remove special characters
      .replace(/\s+/g, '-') // Replace spaces with hyphens
      .replace(/-+/g, '-') // Replace multiple hyphens with single hyphen
      .replace(/(^-|-$)/g, '') // Remove leading/trailing hyphens
      .substring(0, 255) // Limit to 255 characters
  }
}

// Helper function to generate meta title
const generateMetaTitle = () => {
  if (form.name && form.name.trim()) {
    // Generate from product name, limit to 60 characters
    let generatedTitle = form.name.trim()
    // If name is too long, truncate it
    if (generatedTitle.length > 60) {
      generatedTitle = generatedTitle.substring(0, 57) + '...'
    }
    form.meta_title = generatedTitle
  }
}

// Auto-generate slug and meta title when reaching SEO step (step 5)
watch(() => currentStep.value, (step) => {
  if (step === 5) {
    // Auto-generate slug if empty
    if (!form.slug || form.slug.trim() === '') {
      generateSlugFromName()
    }
    // Auto-generate meta title if empty
    if (!form.meta_title || form.meta_title.trim() === '') {
      generateMetaTitle()
    }
  }
}, { immediate: true })

// Watch for variation changes to update selection
watch(filteredVariations, () => {
  selectAllVariations.value = selectedVariations.value.length === filteredVariations.value.length && filteredVariations.value.length > 0
}, { deep: true })
</script>

<style scoped>
/* Custom scrollbar */
::-webkit-scrollbar {
  width: 8px;
  height: 8px;
}

::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-radius: 4px;
}

::-webkit-scrollbar-thumb {
  background: #888;
  border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
  background: #555;
}

/* Dark mode scrollbar */
.dark ::-webkit-scrollbar-track {
  background: #374151;
}

.dark ::-webkit-scrollbar-thumb {
  background: #6b7280;
}

.dark ::-webkit-scrollbar-thumb:hover {
  background: #9ca3af;
}

/* Quill editor customization */
:deep(.ql-toolbar) {
  border-top-left-radius: 0.5rem;
  border-top-right-radius: 0.5rem;
  border-color: #d1d5db !important;
}

:deep(.ql-container) {
  border-bottom-left-radius: 0.5rem;
  border-bottom-right-radius: 0.5rem;
  border-color: #d1d5db !important;
  min-height: 200px;
}

.dark :deep(.ql-toolbar),
.dark :deep(.ql-container) {
  border-color: #4b5563 !important;
}

.dark :deep(.ql-toolbar) {
  background-color: #374151;
}

.dark :deep(.ql-container) {
  background-color: #1f2937;
}

/* Color picker styling */
input[type="color"] {
  -webkit-appearance: none;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  padding: 0;
  width: 30px;
  height: 30px;
}

input[type="color"]::-webkit-color-swatch-wrapper {
  padding: 0;
}

input[type="color"]::-webkit-color-swatch {
  border: none;
  border-radius: 3px;
}
</style>