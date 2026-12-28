my $old = <<'OLD';
        $required = (bool)$this->filter_counted($this->items, true);
OLD
chop $old;
my $new = <<'NEW';
        $required = true;
NEW
chop $new;
s/\Q$old\E/$new/ or die "S08 did not match";
