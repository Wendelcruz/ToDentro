<?php

namespace App\Payments;

/**
 * Gateway sem estorno pela API: o estorno é feito à mão no app do gateway e
 * o admin marca como feito no painel (fila "Estornos a fazer").
 */
interface ManualRefunds {}
