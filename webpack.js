const webpack = require('webpack');

module.exports =
[
  {
    mode: "production",
    //performance: { hints: true },
    entry: {
      client: './src/js/client.js',
      devis: './src/js/devis.js',
      devisShow: './src/js/devisShow.js',
      facture: './src/js/facture.js',
      factureShow: './src/js/factureShow.js',
      produit: './src/js/produit.js',
      statistique: './src/js/statistique.js',
      information: './src/js/information.js',
      adminSection: './src/js/adminSection.js',
      configuration: './src/js/configuration.js',
      documentTemplates: './src/js/documentTemplates.js',
    },
    output: {
      filename: '../js/[name].app.js',
    },
    optimization: {
      minimize: process.env.NODE_ENV === 'production'
    },
    plugins: [
      new webpack.DefinePlugin({
        'process.platform': JSON.stringify('browser')
      }),
    ],
    resolve: {
      fallback: {
        "http": false,
        "https": false,
        "stream": false,
        process: require.resolve('process/browser')
      },
      extensions: ['.js', '.json']
    },
    module: {
      rules: [
        {
          test: /\.less$/,
          use: [
            {
              loader: 'style-loader',
            },
            {
              loader: 'css-loader',
            },
            {
              loader: 'less-loader',
            },
          ],
        },
        {
          test: /\.(css|scss)$/i,
          use: [
            {
              loader: 'style-loader',
            },
            {
              loader: 'css-loader',
            },
            {
              loader: 'postcss-loader',
              options: {
                postcssOptions: {
                  plugins: () => [
                    require('autoprefixer')
                  ]
                }
              }
            },
            {
              loader: 'sass-loader',
            },
          ],
        },
        {
          test: /\.(ttf|eot|svg|gif|png)(\?v=[0-9]\.[0-9]\.[0-9])?$/,
          use: [{
            loader: 'file-loader'
          }]
        },
      ],
    },
  },
];
