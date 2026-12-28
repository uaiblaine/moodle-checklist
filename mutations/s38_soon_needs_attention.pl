my $old = <<'OLD';
return $this->is_due_soon($item) ? 'soon' : '';
OLD
chop $old;
my $new = <<'NEW';
return '';
NEW
chop $new;
s/\Q$old\E/$new/ or die "S38 did not match";
